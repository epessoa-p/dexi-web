<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Manual;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El manual de usuario muestra solo los temas de las pantallas que el usuario
 * tiene en su menú (permisos del cargo + módulos del plan).
 */
class ManualTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_el_administrador_ve_los_temas_de_toda_la_clinica(): void
    {
        $admin = User::where('email', 'admin@clinicademo.test')->firstOrFail();

        $this->actingAs($admin)->get('/manual')->assertOk()
            ->assertSee('Manual de usuario')
            ->assertSee('Consultas y odontograma')
            ->assertSee(Manual::TOPICS['cash.index']['title'])
            ->assertSee('Cargos y permisos')
            // Ve todo lo de la clínica: sin el aviso de «solo lo de tu cargo».
            ->assertDontSee('Este manual muestra solo lo que tu cargo puede usar')
            // Lo de la plataforma es solo del superadmin.
            ->assertDontSee(Manual::TOPICS['plans.index']['summary']);
    }

    public function test_el_odontologo_solo_ve_lo_que_su_cargo_puede_usar(): void
    {
        $dentist = User::where('email', 'odontologo@clinicademo.test')->firstOrFail();

        $this->actingAs($dentist)->get('/manual')->assertOk()
            ->assertSee('Consultas y odontograma')
            ->assertSee('Este manual muestra solo lo que tu cargo puede usar')
            ->assertDontSee(Manual::TOPICS['cash.index']['summary'])
            ->assertDontSee(Manual::TOPICS['finance-accounts.index']['summary'])
            ->assertDontSee(Manual::TOPICS['cargos.index']['summary']);
    }

    public function test_dentro_de_cada_tema_solo_salen_los_pasos_que_el_cargo_puede_hacer(): void
    {
        $demo = \App\Models\Company::where('ruc', '1000000001')->firstOrFail();
        $cajero = User::create(['name' => 'caj', 'email' => 'caj@clinicademo.test', 'password' => 'Secreta123']);
        $cajero->companies()->attach($demo->id, ['role_id' => \App\Models\Role::where('slug', 'cajero')->value('id'), 'active' => true]);

        // El cajero ve Ventas y Caja, cobra y cierra, pero no anula ventas.
        $this->actingAs($cajero)->withSession(['current_company_id' => $demo->id])->get('/manual')->assertOk()
            ->assertSee('Abre una venta para ver su detalle o reimprimir el recibo.')
            ->assertSee('Al cerrar, cuenta el efectivo')
            ->assertSee('Si quedó saldo, registra ahí mismo el abono.')
            ->assertDontSee('anula la venta con un motivo')
            ->assertDontSee('Una venta no se edita: se anula.');

        // El administrador sí ve cómo anular.
        $admin = User::where('email', 'admin@clinicademo.test')->firstOrFail();
        $this->actingAs($admin)->get('/manual')->assertOk()
            ->assertSee('anula la venta con un motivo')
            ->assertSee('Una venta no se edita: se anula.');

        // Toda marca de permiso apunta a un permiso que existe.
        $perms = \App\Models\Permission::pluck('slug')->all();
        foreach (Manual::TOPICS as $route => $topic) {
            foreach ([...$topic['steps'], ...($topic['tips'] ?? [])] as $line) {
                foreach (is_array($line) ? explode('|', $line['can']) : [] as $perm) {
                    $this->assertContains($perm, $perms, "{$route}: permiso {$perm} no existe");
                }
            }
            // Ningún tema queda sin pasos para quien solo puede verlo.
            $this->assertNotSame([], Manual::allowed($topic['steps'], fn () => false), "{$route} sin pasos de solo lectura");
        }
    }

    public function test_el_boton_de_ayuda_abre_el_tema_de_la_pantalla_actual(): void
    {
        $admin = User::where('email', 'admin@clinicademo.test')->firstOrFail();

        $this->actingAs($admin)->get('/caja')->assertOk()
            ->assertSee(route('manual.index').'#m-cash-index', false);
    }

    public function test_la_api_del_manual_para_la_app_respeta_los_permisos(): void
    {
        $demo = \App\Models\Company::where('ruc', '1000000001')->firstOrFail();
        $call = function (string $email) use ($demo) {
            $this->app['auth']->forgetGuards();
            $token = User::where('email', $email)->firstOrFail()->createToken('test')->plainTextToken;

            return $this->withHeaders(['Authorization' => "Bearer {$token}", 'X-Company-Id' => $demo->id, 'Accept' => 'application/json'])
                ->getJson('/api/v1/manual')->assertOk();
        };

        $admin = $call('admin@clinicademo.test')->assertJsonPath('partial', false)->json('sections');
        $adminTitles = collect($admin)->pluck('topics')->flatten(1)->pluck('title');
        $this->assertContains(Manual::TOPICS['cash.index']['title'], $adminTitles);

        $dentist = $call('odontologo@clinicademo.test')->assertJsonPath('partial', true)->json('sections');
        $dentistTitles = collect($dentist)->pluck('topics')->flatten(1)->pluck('title');
        $this->assertContains('Consultas y odontograma', $dentistTitles);
        $this->assertNotContains(Manual::TOPICS['cash.index']['title'], $dentistTitles);
        $this->assertNotContains(Manual::TOPICS['finance-accounts.index']['title'], $dentistTitles);
        $this->assertArrayNotHasKey('url', $dentist[0]['topics'][0]);
    }

    public function test_sin_sesion_no_se_ve(): void
    {
        $this->get('/manual')->assertRedirect('/login');
    }
}
