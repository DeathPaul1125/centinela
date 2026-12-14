<?php

namespace App\Http\Controllers;

use App\Models\Activation;
use App\Models\Customer;
use App\Models\License;
use App\Services\LicenseSigner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LicenseController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search'));
        $status = (string) $request->query('status');

        $licenses = License::with('customer:id,name')
            ->withCount('activeActivations')
            ->when($search !== '', function ($q) use ($search) {
                $id = preg_match('/^L-?0*(\d+)$/i', $search, $m) ? (int) $m[1] : null;
                $q->where(fn ($q) => $q
                    ->where('license_key', 'like', "%{$search}%")
                    ->orWhere('plan', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                    ->when($id, fn ($q) => $q->orWhere('id', $id)));
            })
            ->when($status === 'expired', fn ($q) => $q->where('status', 'active')->where('expires_at', '<=', now()))
            ->when($status === 'active', fn ($q) => $q->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now())))
            ->when(in_array($status, ['suspended', 'revoked'], true), fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('licenses/Index', [
            'licenses' => $licenses,
            'filters' => ['search' => $search, 'status' => $status],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('licenses/Form', [
            'license' => null,
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
            'defaults' => [
                'customer_id' => $request->integer('customer') ?: null,
                'lease_days' => config('licenses.default_lease_days'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $license = License::create($this->data($request) + [
            'license_key' => License::generateKey(),
            'product' => config('licenses.product'),
            'status' => 'active',
        ]);
        $license->log('created', 'Licencia creada.', ['user_id' => $request->user()->id]);

        return to_route('licenses.show', $license)->with('success', 'Licencia creada. Entrega la clave al cliente.');
    }

    public function show(License $license, LicenseSigner $signer): Response
    {
        $license->load([
            'customer',
            'activations' => fn ($q) => $q->orderByRaw('released_at is not null')->latest('last_seen_at'),
        ]);

        return Inertia::render('licenses/Show', [
            'license' => $license,
            'events' => $license->events()->with('user:id,name')->latest('created_at')->latest('id')->limit(50)->get(),
            'signerConfigured' => $signer->configured(),
            'apiUrl' => rtrim(config('app.url'), '/'),
            // Token sin conexion recien generado (solo se muestra una vez).
            'offlineToken' => session('offline_token'),
        ]);
    }

    public function edit(License $license): Response
    {
        return Inertia::render('licenses/Form', [
            'license' => $license,
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
            'defaults' => null,
        ]);
    }

    public function update(Request $request, License $license): RedirectResponse
    {
        $license->update($this->data($request));
        $license->log('updated', 'Datos de la licencia modificados.', ['user_id' => $request->user()->id]);

        return to_route('licenses.show', $license)
            ->with('success', 'Licencia actualizada. Los servidores activados recibirán los cambios en su próxima revalidación.');
    }

    public function destroy(License $license): RedirectResponse
    {
        $license->delete();

        return to_route('licenses.index')->with('success', 'Licencia eliminada.');
    }

    /** Suspender, revocar o reactivar. */
    public function status(Request $request, License $license): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(License::STATUSES)]]);

        if ($license->status !== $data['status']) {
            $license->update($data);
            $label = ['active' => 'reactivada', 'suspended' => 'suspendida', 'revoked' => 'revocada'][$data['status']];
            $license->log($data['status'], "Licencia {$label}.", ['user_id' => $request->user()->id]);
        }

        return back()->with('success', 'Estado actualizado.');
    }

    /** Cambia la clave: la anterior deja de valer. */
    public function regenerateKey(Request $request, License $license): RedirectResponse
    {
        $license->update(['license_key' => License::generateKey()]);
        $license->log('key_changed', 'Clave de licencia regenerada.', ['user_id' => $request->user()->id]);

        return back()->with('success', 'Clave regenerada. La clave anterior ya no funciona.');
    }

    /** Emite un token para instalar sin conexion (se pega en la consola del cliente). */
    public function offlineToken(Request $request, License $license, LicenseSigner $signer): RedirectResponse
    {
        $data = $request->validate([
            'fingerprint' => ['required', 'string', 'regex:/^[A-Fa-f0-9]{16,64}$/'],
        ], [
            'fingerprint.regex' => 'La huella no tiene el formato esperado. Cópiala de la pantalla Licencia del servidor del cliente.',
        ], ['fingerprint' => 'huella']);

        if (! $signer->configured()) {
            return back()->withErrors(['fingerprint' => 'No hay clave de firma configurada en este servidor (LICENSE_PRIVATE_KEY).']);
        }
        if ($license->effective_status !== 'active') {
            return back()->withErrors(['fingerprint' => 'La licencia no está activa: no se puede emitir.']);
        }

        $fingerprint = strtoupper($data['fingerprint']);
        $token = $signer->sign($license->load('customer')->claims($fingerprint, false));
        $license->log('offline_token', 'Token sin conexión emitido.', [
            'user_id' => $request->user()->id,
            'fingerprint' => $fingerprint,
        ]);

        return back()->with('offline_token', $token)->with('success', 'Token generado.');
    }

    /** Libera una activacion para que la licencia pueda activarse en otro equipo. */
    public function release(Request $request, Activation $activation): RedirectResponse
    {
        if ($activation->released_at === null) {
            $activation->update(['released_at' => now()]);
            $activation->license->log('released', 'Activación liberada ('.($activation->hostname ?: 'equipo sin nombre').').', [
                'user_id' => $request->user()->id,
                'fingerprint' => $activation->fingerprint,
                'hostname' => $activation->hostname,
            ]);
        }

        return back()->with('success', 'Activación liberada.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'plan' => 'required|string|max:50',
            'max_agents' => 'nullable|integer|min:1|max:1000000',
            'expires_at' => 'nullable|date',
            'lease_days' => 'required|integer|min:1|max:365',
            'max_activations' => 'required|integer|min:1|max:100',
            'features' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:5000',
        ], [], [
            'customer_id' => 'cliente',
            'plan' => 'plan',
            'max_agents' => 'equipos',
            'expires_at' => 'vencimiento',
            'lease_days' => 'días sin conexión',
            'max_activations' => 'activaciones',
            'features' => 'funciones',
            'notes' => 'notas',
        ]);

        // "a, b c" -> ["a", "b", "c"]
        $data['features'] = array_values(array_unique(array_filter(
            preg_split('/[\s,;]+/', (string) ($data['features'] ?? ''))
        )));

        // La licencia vale hasta el final del dia indicado.
        if (! empty($data['expires_at'])) {
            $data['expires_at'] = \Illuminate\Support\Carbon::parse($data['expires_at'])->endOfDay();
        }

        return $data;
    }
}
