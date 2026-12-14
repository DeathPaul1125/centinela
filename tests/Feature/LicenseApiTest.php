<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\License;
use App\Models\User;
use App\Services\LicenseSigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseApiTest extends TestCase
{
    use RefreshDatabase;

    private const FP = '06DC14A1A1C06F8BD7439FDDA338AA72';

    private string $publicKey;

    protected function setUp(): void
    {
        parent::setUp();

        // Clave de prueba: nunca se usa la real en las pruebas.
        $seed = random_bytes(32);
        config(['licenses.private_key' => bin2hex($seed), 'licenses.private_key_path' => null]);
        $this->publicKey = sodium_crypto_sign_publickey(sodium_crypto_sign_seed_keypair($seed));
    }

    private function license(array $attributes = []): License
    {
        $customer = Customer::create(['name' => 'Municipalidad de Prueba']);

        return License::create($attributes + [
            'customer_id' => $customer->id,
            'license_key' => License::generateKey(),
            'product' => 'centinela',
            'plan' => 'pro',
            'max_agents' => 50,
            'features' => ['reportes'],
            'expires_at' => now()->addYear(),
            'lease_days' => 14,
            'max_activations' => 1,
            'status' => 'active',
        ]);
    }

    private function api(string $action, License|string $license, string $fingerprint = self::FP, array $extra = [])
    {
        return $this->postJson("/api/v1/licenses/{$action}", $extra + [
            'license_key' => is_string($license) ? $license : $license->license_key,
            'fingerprint' => $fingerprint,
            'product' => 'centinela',
            'version' => '3.0.0',
            'hostname' => 'SRV-PRUEBA',
            'agents' => 12,
        ]);
    }

    /** Verifica la firma igual que lo hace el programa y devuelve los datos. */
    private function claims(string $token): array
    {
        [$payload, $signature] = explode('.', $token);
        $decode = fn (string $s) => base64_decode(strtr($s, '-_', '+/'));

        $this->assertTrue(
            sodium_crypto_sign_verify_detached($decode($signature), $payload, $this->publicKey),
            'La firma del token no verifica con la clave publica.'
        );

        return json_decode($decode($payload), true);
    }

    public function test_activar_devuelve_un_token_firmado_con_los_datos_de_la_licencia(): void
    {
        $license = $this->license();

        $response = $this->api('activate', $license)->assertOk();
        $claims = $this->claims($response->json('token'));

        $this->assertSame($license->code, $claims['license_id']);
        $this->assertSame('Municipalidad de Prueba', $claims['customer']);
        $this->assertSame('centinela', $claims['product']);
        $this->assertSame('pro', $claims['plan']);
        $this->assertSame(50, $claims['max_agents']);
        $this->assertSame(['reportes'], $claims['features']);
        $this->assertSame(self::FP, $claims['fingerprint']);
        $this->assertSame($license->expires_at->timestamp, $claims['expires_at']);
        $this->assertEqualsWithDelta(now()->addDays(14)->timestamp, $claims['lease_until'], 5);

        $this->assertDatabaseHas('activations', [
            'license_id' => $license->id, 'fingerprint' => self::FP, 'hostname' => 'SRV-PRUEBA', 'agents' => 12,
        ]);
    }

    public function test_licencia_perpetua_y_sin_limite_viaja_con_nulos(): void
    {
        $license = $this->license(['expires_at' => null, 'max_agents' => null, 'features' => null]);

        $token = $this->api('activate', $license)->assertOk()->json('token');
        $payload = base64_decode(strtr(explode('.', $token)[0], '-_', '+/'));

        $this->assertStringContainsString('"max_agents":null', $payload);
        $this->assertStringContainsString('"expires_at":null', $payload);
        $this->assertStringContainsString('"features":[]', $payload);
    }

    public function test_la_clave_no_distingue_mayusculas_ni_espacios(): void
    {
        $license = $this->license();

        $this->api('activate', '  '.strtolower($license->license_key).' ')->assertOk();
    }

    public function test_clave_inexistente_se_rechaza(): void
    {
        $this->api('activate', 'CENT-AAAAA-BBBBB-CCCCC-DDDDD')
            ->assertStatus(404)
            ->assertJsonStructure(['message']);
    }

    public function test_solicitud_incompleta_responde_json_con_mensaje(): void
    {
        $this->post('/api/v1/licenses/activate', ['license_key' => 'x'])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_validar_exige_haber_activado_en_ese_equipo(): void
    {
        $license = $this->license();

        $this->api('validate', $license)->assertStatus(403);

        $this->api('activate', $license)->assertOk();
        $token = $this->api('validate', $license, self::FP, ['agents' => 20])->assertOk()->json('token');

        $this->claims($token);
        $this->assertDatabaseHas('activations', ['license_id' => $license->id, 'agents' => 20]);
        $this->assertSame(1, $license->activations()->count());
    }

    public function test_no_se_activa_en_mas_equipos_de_los_permitidos(): void
    {
        $license = $this->license();
        $otro = 'FFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF';

        $this->api('activate', $license)->assertOk();
        $this->api('activate', $license, $otro)->assertStatus(409);

        // Reactivar en el mismo equipo no consume otro lugar.
        $this->api('activate', $license)->assertOk();

        // Al liberar la activacion, el primero deja de validar y el otro puede activar.
        $license->activations()->first()->update(['released_at' => now()]);
        $this->api('validate', $license)->assertStatus(403);
        $this->api('activate', $license, $otro)->assertOk();
    }

    public function test_licencia_suspendida_revocada_o_vencida_se_rechaza(): void
    {
        $license = $this->license();
        $this->api('activate', $license)->assertOk();

        $license->update(['status' => 'suspended']);
        $this->api('validate', $license)->assertStatus(403)->assertJsonFragment(['message' => 'La licencia está suspendida. Contacta a tu proveedor.']);

        $license->update(['status' => 'revoked']);
        $this->api('validate', $license)->assertStatus(403)->assertJsonFragment(['message' => 'La licencia fue revocada.']);

        $license->update(['status' => 'active', 'expires_at' => now()->subDay()]);
        $this->api('validate', $license)->assertStatus(403);

        $license->update(['expires_at' => now()->addMonth()]);
        $this->api('validate', $license)->assertOk();

        // Cada motivo de rechazo queda anotado una sola vez.
        $this->assertSame(3, $license->events()->where('type', 'rejected')->count());
    }

    public function test_licencia_de_otro_producto_se_rechaza(): void
    {
        $license = $this->license();

        $this->api('activate', $license, self::FP, ['product' => 'otro'])->assertStatus(403);
    }

    public function test_sin_clave_de_firma_responde_503_y_no_4xx(): void
    {
        config(['licenses.private_key' => null]);

        $this->api('activate', $this->license())->assertStatus(503);
    }

    public function test_el_limite_de_peticiones_responde_503_y_no_429(): void
    {
        config(['licenses.api_rate_limit' => 2]);
        $license = $this->license();

        $this->api('activate', $license)->assertOk();
        $this->api('validate', $license)->assertOk();
        $this->api('validate', $license)->assertStatus(503);
    }

    public function test_token_sin_conexion_desde_el_panel(): void
    {
        $license = $this->license();
        $this->actingAs(User::factory()->create());

        $this->post(route('licenses.token', $license), ['fingerprint' => 'no-es-una-huella'])
            ->assertSessionHasErrors('fingerprint');

        $response = $this->post(route('licenses.token', $license), ['fingerprint' => strtolower(self::FP)]);
        $claims = $this->claims($response->getSession()->get('offline_token'));

        $this->assertSame(self::FP, $claims['fingerprint']);
        $this->assertNull($claims['lease_until']);
        $this->assertSame(app(LicenseSigner::class)->verify($response->getSession()->get('offline_token')), $claims);
    }

    public function test_el_panel_exige_iniciar_sesion(): void
    {
        $license = $this->license();

        $this->get('/licencias')->assertRedirect('/login');
        $this->get("/licencias/{$license->id}")->assertRedirect('/login');
        $this->post(route('licenses.token', $license), ['fingerprint' => self::FP])->assertRedirect('/login');
        $this->get('/clientes')->assertRedirect('/login');
    }

    public function test_solo_se_puede_registrar_la_primera_cuenta(): void
    {
        $this->get('/register')->assertOk();

        User::factory()->create();

        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Intruso', 'email' => 'intruso@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'intruso@example.com']);
    }
}
