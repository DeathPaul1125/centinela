<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\License;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['licenses.private_key' => bin2hex(random_bytes(32)), 'licenses.private_key_path' => null]);
        $this->actingAs(User::factory()->create());
    }

    public function test_alta_de_cliente_y_licencia_y_pantallas(): void
    {
        $this->post('/clientes', ['name' => 'Cliente Uno', 'email' => 'no-es-correo'])->assertSessionHasErrors('email');
        $this->post('/clientes', ['name' => 'Cliente Uno', 'tax_id' => '123456-7'])->assertRedirect('/clientes');
        $customer = Customer::firstOrFail();

        $this->post('/licencias', [
            'customer_id' => $customer->id,
            'plan' => 'pro',
            'max_agents' => null,
            'expires_at' => '2030-01-31',
            'lease_days' => 7,
            'max_activations' => 2,
            'features' => 'reportes, chat',
        ])->assertRedirect();

        $license = License::firstOrFail();
        $this->assertMatchesRegularExpression('/^CENT(-[A-Z2-9]{5}){4}$/', $license->license_key);
        $this->assertSame(['reportes', 'chat'], $license->features);
        $this->assertNull($license->max_agents);
        $this->assertSame('2030-01-31 23:59:59', $license->expires_at->format('Y-m-d H:i:s'));
        $this->assertSame('L-000001', $license->code);

        foreach (['/dashboard', '/clientes', '/clientes/create', "/clientes/{$customer->id}/edit", '/licencias',
            '/licencias?search=Uno&status=active', '/licencias?search=L-1', '/licencias/create',
            "/licencias/{$license->id}", "/licencias/{$license->id}/edit"] as $url) {
            $this->get($url)->assertOk();
        }

        // Un cliente con licencias no se elimina.
        $this->delete("/clientes/{$customer->id}");
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_estado_clave_y_liberacion(): void
    {
        $license = License::create([
            'customer_id' => Customer::create(['name' => 'C'])->id,
            'license_key' => License::generateKey(),
            'plan' => 'pro', 'lease_days' => 14, 'max_activations' => 1,
        ]);
        $old = $license->license_key;

        $this->post("/licencias/{$license->id}/estado", ['status' => 'cualquiera'])->assertSessionHasErrors('status');
        $this->post("/licencias/{$license->id}/estado", ['status' => 'suspended']);
        $this->assertSame('suspended', $license->fresh()->status);

        $this->post("/licencias/{$license->id}/clave");
        $this->assertNotSame($old, $license->fresh()->license_key);

        $activation = $license->activations()->create(['fingerprint' => 'ABCDEF0123456789', 'activated_at' => now()]);
        $this->delete("/activaciones/{$activation->id}");
        $this->assertNotNull($activation->fresh()->released_at);

        $this->delete("/licencias/{$license->id}")->assertRedirect('/licencias');
        $this->assertDatabaseCount('licenses', 0);
        $this->assertDatabaseCount('activations', 0);
    }
}
