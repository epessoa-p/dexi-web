<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Ficha de la clínica para el superadmin: último inicio de sesión, último uso
 * de la clínica y último registro; y el menú lateral que se contrae a íconos.
 */
class CompanyActivityTest extends TestCase
{
    use RefreshDatabase;

    protected Company $demo;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->demo = Company::where('ruc', '1000000001')->firstOrFail();
        $this->admin = User::where('email', 'admin@clinicademo.test')->firstOrFail();
    }

    protected function lastSeen(): ?string
    {
        return DB::table('company_user')->where('company_id', $this->demo->id)->where('user_id', $this->admin->id)->value('last_seen_at');
    }

    public function test_iniciar_sesion_y_usar_la_clinica_quedan_registrados(): void
    {
        $this->post('/login', ['email' => 'admin@clinicademo.test', 'password' => 'Admin@1234'])->assertRedirect();
        $admin = $this->admin->fresh();
        $this->assertNotNull($admin->last_login_at);
        $this->assertSame('web', $admin->last_login_via);
        $this->assertSame('127.0.0.1', $admin->last_login_ip);

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $first = $this->lastSeen();
        $this->assertNotNull($first);

        // Como mucho una escritura cada 5 minutos.
        $this->travel(2)->minutes();
        $this->actingAs($admin)->get('/dashboard');
        $this->assertSame($first, $this->lastSeen());
        $this->travel(6)->minutes();
        $this->actingAs($admin)->get('/dashboard');
        $this->assertNotSame($first, $this->lastSeen());

        // Por la app también.
        $this->postJson('/api/v1/auth/login', ['email' => 'admin@clinicademo.test', 'password' => 'Admin@1234', 'device_name' => 'test'])->assertOk();
        $this->assertSame('app', $admin->fresh()->last_login_via);
    }

    public function test_el_superadmin_ve_la_actividad_en_la_ficha_y_en_el_listado(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertOk();
        $super = User::where('email', 'superadmin@dexi.test')->firstOrFail();

        $this->actingAs($super)->get("/admin/companies/{$this->demo->id}")->assertOk()
            ->assertSee('Última sesión')
            ->assertSee('Último inicio de sesión')
            ->assertSee('Último registro')
            ->assertSee('Uso por módulo')
            ->assertSee('Paciente registrado')
            ->assertSee('Último acceso a la clínica')
            ->assertSee($this->admin->name);

        $this->actingAs($super)->get('/admin/companies')->assertOk()
            ->assertSee('Último acceso')
            ->assertSee('hora de la clínica');
    }

    public function test_el_menu_se_contrae_a_iconos_con_su_lista_al_lado(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertSee('id="sidebarToggle"', false)
            ->assertSee("classList.add('sidebar-mini')", false)
            ->assertSee('Contraer el menú')
            ->assertSee('data-label="Pacientes"', false);
    }
}
