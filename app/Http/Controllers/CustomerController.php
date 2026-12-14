<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search'));

        $customers = Customer::withCount('licenses')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('tax_id', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('contact_name', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('customers/Index', [
            'customers' => $customers,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('customers/Form', ['customer' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::create($this->data($request));

        // Atajo: al crear un cliente desde "nueva licencia" se vuelve a ese formulario.
        if ($request->boolean('then_license')) {
            return to_route('licenses.create', ['customer' => $customer->id])->with('success', 'Cliente creado.');
        }

        return to_route('customers.index')->with('success', 'Cliente creado.');
    }

    public function edit(Customer $customer): Response
    {
        return Inertia::render('customers/Form', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->data($request));

        return to_route('customers.index')->with('success', 'Cliente actualizado.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->licenses()->exists()) {
            return back()->with('error', 'No se puede eliminar: el cliente tiene licencias. Elimínalas primero.');
        }
        $customer->delete();

        return to_route('customers.index')->with('success', 'Cliente eliminado.');
    }

    private function data(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'tax_id' => 'nullable|string|max:50',
            'contact_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:5000',
        ], [], [
            'name' => 'nombre',
            'tax_id' => 'NIT',
            'contact_name' => 'contacto',
            'email' => 'correo',
            'phone' => 'teléfono',
            'notes' => 'notas',
        ]);
    }
}
