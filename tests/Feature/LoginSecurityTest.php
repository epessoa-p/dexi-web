<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\LoginLock;
use App\Models\Personal;
use App\Models\User;
use App\Support\Tenancy;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bloqueo por intentos fallidos: por cuenta y por conexión (IP). Mientras dura,
 * ni la contraseña correcta deja entrar, y el botón sale desactivado.
 */
class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'odontologo@clinicademo.test';

    private const PASSWORD = 'Admin@1234';

    private User $user;

    private Company $demo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = User::where('email', self::EMAIL)->firstOrFail();
        $this->demo = Company::where('ruc', '1000000001')->firstOrFail();
    }

    private function webLogin(string $email, string $password, string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('login'))
            ->post(route('login.store'), ['email' => $email, 'password' => $password]);
    }

    public function test_cinco_fallos_bloquean_la_cuenta_aunque_despues_acierte(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->webLogin(self::EMAIL, 'mala-'.$i)->assertSessionHasErrors('email');
        }
        // Avisa cuando quedan pocos intentos (el correo cuenta igual con mayúsculas).
        $this->webLogin(strtoupper(self::EMAIL), 'mala-4')
            ->assertSessionHasErrors(['email' => 'Las credenciales no son válidas. Te queda 1 intento antes de que la cuenta se bloquee por seguridad.']);
        $this->webLogin(self::EMAIL, 'mala-5');

        $this->assertTrue(LoginLock::where('type', 'account')->where('key', self::EMAIL)->first()->isLocked());

        // Con la contraseña correcta tampoco entra mientras dure el bloqueo.
        $this->webLogin(self::EMAIL, self::PASSWORD)->assertSessionHasErrors('email');
        $this->assertGuest();

        // La pantalla de login sale con el botón desactivado y la cuenta regresiva.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->withSession(['_old_input' => ['email' => self::EMAIL]])
            ->get(route('login'))->assertOk()
            ->assertSee('id="loginLock"', false)
            ->assertSee('data-reason="account"', false)
            ->assertSee('id="loginButton" disabled', false);

        // Otra cuenta desde la misma conexión sigue pudiendo entrar.
        $this->webLogin('admin@clinicademo.test', self::PASSWORD);
        $this->assertAuthenticated();
        auth()->logout();

        // Pasado el bloqueo, entra y el contador vuelve a cero.
        $this->travel(16)->minutes();
        $this->webLogin(self::EMAIL, self::PASSWORD);
        $this->assertAuthenticatedAs($this->user);
        $this->assertNull(LoginLock::where('type', 'account')->where('key', self::EMAIL)->first());
    }

    public function test_un_segundo_bloqueo_dura_el_doble(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->webLogin(self::EMAIL, 'mala-clave');
        }
        $this->travel(16)->minutes();
        for ($i = 0; $i < 5; $i++) {
            $this->webLogin(self::EMAIL, 'mala-clave');
        }

        $lock = LoginLock::where('type', 'account')->where('key', self::EMAIL)->first();
        $this->assertSame(2, $lock->lockouts);
        $this->assertEqualsWithDelta(30, now()->diffInMinutes($lock->locked_until), 1);
    }

    public function test_muchos_fallos_desde_una_ip_la_bloquean_para_cualquier_cuenta(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->webLogin("intruso{$i}@x.test", 'mala-clave', '203.0.113.9');
        }

        // Desde esa IP ni la cuenta correcta entra; desde otra, sí.
        $this->webLogin(self::EMAIL, self::PASSWORD, '203.0.113.9')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get(route('login'))
            ->assertSee('data-reason="ip"', false)->assertSee('id="loginButton" disabled', false);

        $this->webLogin(self::EMAIL, self::PASSWORD, '198.51.100.7');
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_la_api_responde_429_con_los_segundos_que_faltan(): void
    {
        $body = ['email' => self::EMAIL, 'password' => 'mala', 'device_name' => 'test'];
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/auth/login', $body)->assertStatus(422);
        }
        $this->postJson('/api/v1/auth/login', $body)->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'El correo o la contraseña no son correctos. Te queda 1 intento antes de que la cuenta se bloquee por seguridad.');
        $this->postJson('/api/v1/auth/login', $body)->assertStatus(429)->assertJsonPath('code', 'login_locked');

        // Ni con la contraseña correcta: 429 con los segundos que faltan.
        $response = $this->postJson('/api/v1/auth/login', ['password' => self::PASSWORD] + $body)
            ->assertStatus(429)
            ->assertJsonPath('code', 'login_locked')
            ->assertJsonPath('reason', 'account')
            ->assertHeader('Retry-After');
        $this->assertGreaterThan(800, $response->json('retry_after'));
        $this->assertStringContainsString('esta cuenta quedó bloqueada', $response->json('message'));
    }

    public function test_el_administrador_desbloquea_desde_personal_y_otra_clinica_no(): void
    {
        $personal = app(Tenancy::class)->runFor($this->demo->id, fn () => Personal::create([
            'user_id' => $this->user->id, 'full_name' => 'Dra. Pérez', 'active' => true,
        ]));
        for ($i = 0; $i < 5; $i++) {
            $this->webLogin(self::EMAIL, 'mala-clave');
        }

        // Otra clínica no puede tocar a esta persona.
        $sonrisa = User::where('email', 'admin@sonrisa.test')->firstOrFail();
        $this->assertContains($this->actingAs($sonrisa)->post(route('personal.unlock', $personal))->status(), [403, 404]);
        $this->assertNotNull(LoginLock::active()->where('key', self::EMAIL)->first());

        $admin = User::where('email', 'admin@clinicademo.test')->firstOrFail();
        $as = fn () => $this->actingAs($admin)->withSession(['current_company_id' => $this->demo->id]);
        $as()->get(route('personal.index'))->assertOk()
            ->assertSee('Bloqueado')->assertSee(route('personal.unlock', $personal), false);
        $as()->post(route('personal.unlock', $personal))->assertSessionHas('success');

        $this->assertNull(LoginLock::active()->where('key', self::EMAIL)->first());
    }

    public function test_el_superadmin_ve_y_quita_bloqueos(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->webLogin("x{$i}@x.test", 'mala-clave', '203.0.113.9');
        }
        $root = User::where('email', 'superadmin@dexi.test')->firstOrFail();
        $lock = LoginLock::active()->where('type', 'ip')->firstOrFail();

        $this->actingAs($root)->get(route('login-locks.index'))->assertOk()->assertSee('203.0.113.9');
        $this->actingAs($root)->delete(route('login-locks.destroy', $lock))->assertSessionHas('success');
        $this->assertNull(LoginLock::active()->where('type', 'ip')->first());

        // Una clínica no entra a esta pantalla.
        $admin = User::where('email', 'admin@clinicademo.test')->firstOrFail();
        $this->actingAs($admin)->withSession(['current_company_id' => $this->demo->id])->get(route('login-locks.index'))->assertForbidden();
    }
}
