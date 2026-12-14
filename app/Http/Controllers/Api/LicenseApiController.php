<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Services\LicenseSigner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * API que consume el programa (Centinela) para activar y revalidar su licencia.
 *
 *   POST /api/v1/licenses/activate
 *   POST /api/v1/licenses/validate
 *     { "license_key", "fingerprint", "product", "version", "hostname", "agents" }
 *   200 { "token": "<datos>.<firma>" }
 *   4xx { "message": "motivo" }
 *
 * Ojo: el programa trata CUALQUIER respuesta 4xx como "licencia rechazada" y la
 * desactiva. Los fallos que no son un rechazo deben responder 5xx.
 */
class LicenseApiController extends Controller
{
    public function __construct(private LicenseSigner $signer) {}

    public function activate(Request $request): JsonResponse
    {
        return $this->handle($request, true);
    }

    public function validateLicense(Request $request): JsonResponse
    {
        return $this->handle($request, false);
    }

    private function handle(Request $request, bool $activating): JsonResponse
    {
        if (! $this->signer->configured()) {
            return $this->fail(503, 'El servidor de licencias no tiene configurada su clave de firma.');
        }

        $validator = Validator::make($request->all(), [
            'license_key' => 'required|string|max:100',
            'fingerprint' => 'required|string|min:8|max:64',
            'product' => 'nullable|string|max:50',
            'version' => 'nullable|string|max:30',
            'hostname' => 'nullable|string|max:255',
            'agents' => 'nullable|integer|min:0',
        ]);
        if ($validator->fails()) {
            return $this->fail(422, 'Solicitud incompleta: '.$validator->errors()->first());
        }

        $key = strtoupper(trim($request->input('license_key')));
        $fingerprint = strtoupper(trim($request->input('fingerprint')));
        $seen = [
            'hostname' => $request->input('hostname'),
            'version' => $request->input('version'),
            'agents' => $request->input('agents'),
            'ip' => $request->ip(),
            'last_seen_at' => now(),
        ];
        $context = ['fingerprint' => $fingerprint, 'hostname' => $seen['hostname'], 'ip' => $seen['ip']];

        $license = License::with('customer')->where('license_key', $key)->first();
        if (! $license) {
            return $this->fail(404, 'La clave de licencia no existe.');
        }

        $product = $request->input('product');
        if ($product && $product !== $license->product) {
            return $this->reject($license, 403, 'La licencia es de otro producto.', $context);
        }
        if ($license->status === 'revoked') {
            return $this->reject($license, 403, 'La licencia fue revocada.', $context);
        }
        if ($license->status === 'suspended') {
            return $this->reject($license, 403, 'La licencia está suspendida. Contacta a tu proveedor.', $context);
        }
        if ($license->isExpired()) {
            return $this->reject($license, 403, 'La licencia venció el '.$license->expires_at->format('d/m/Y').'.', $context);
        }

        // Activaciones: se resuelve dentro de una transaccion para que dos equipos
        // no puedan ocupar a la vez el ultimo lugar libre.
        $error = DB::transaction(function () use ($license, $fingerprint, $seen, $activating, $context) {
            License::whereKey($license->id)->lockForUpdate()->first();

            $activation = $license->activations()->where('fingerprint', $fingerprint)->first();

            if ($activation && $activation->released_at === null) {
                $activation->update($seen);

                return null;
            }

            if (! $activating) {
                return [403, 'La licencia no está activada en este equipo. Actívala de nuevo con tu clave.'];
            }

            if ($license->activeActivations()->count() >= $license->max_activations) {
                return [409, 'La licencia ya está activada en otro equipo. Pide a tu proveedor que libere la activación anterior.'];
            }

            if ($activation) {
                $activation->update($seen + ['released_at' => null, 'activated_at' => now()]);
            } else {
                $license->activations()->create($seen + ['fingerprint' => $fingerprint, 'activated_at' => now()]);
            }
            $license->log('activated', 'Activada en '.($seen['hostname'] ?: 'equipo sin nombre').'.', $context);

            return null;
        });

        if ($error) {
            return $this->reject($license, $error[0], $error[1], $context);
        }

        return response()->json(['token' => $this->signer->sign($license->claims($fingerprint, true))]);
    }

    private function reject(License $license, int $status, string $message, array $context): JsonResponse
    {
        // Un servidor rechazado reintenta cada pocas horas: no se repite el mismo aviso.
        $repeated = $license->events()
            ->where('type', 'rejected')
            ->where('fingerprint', $context['fingerprint'])
            ->where('message', $message)
            ->where('created_at', '>=', now()->subDay())
            ->exists();
        if (! $repeated) {
            $license->log('rejected', $message, $context);
        }

        return $this->fail($status, $message);
    }

    private function fail(int $status, string $message): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }
}
