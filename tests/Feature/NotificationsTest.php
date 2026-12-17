<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Role;
use App\Models\SystemUpdate;
use App\Models\User;
use App\Support\Alerts;
use App\Support\Tenancy;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Campana: pendientes calculados en vivo (por plan y permiso) y novedades de
 * Dexi con «sin leer» hasta que la persona abre la campana.
 */
class NotificationsTest extends TestCase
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

    /** Un producto con mínimo 5 y la existencia indicada. */
    protected function product(float $quantity): Product
    {
        app(Tenancy::class)->setCompany($this->demo);
        $product = Product::create(['name' => 'Guantes de nitrilo', 'min_stock' => 5, 'active' => true]);
        ProductStock::create(['product_id' => $product->id, 'branch_id' => Branch::where('company_id', $this->demo->id)->value('id'), 'quantity' => $quantity]);

        return $product;
    }

    protected function keys(User $user): array
    {
        app(Tenancy::class)->setCompany($this->demo);
        Alerts::forget($user, $this->demo);

        return array_column(Alerts::for($user, $this->demo), 'key');
    }

    public function test_el_stock_bajo_aparece_solo_con_permiso_y_modulo_y_se_va_al_resolverlo(): void
    {
        $product = $this->product(2);
        $this->assertContains('low', $this->keys($this->admin));

        // Un cargo sin permiso de productos no lo ve.
        $role = Role::create(['slug' => 'sin_permisos', 'name' => 'Sin permisos']);
        $nobody = User::create(['name' => 'Nadie', 'email' => 'nadie@clinicademo.test', 'password' => 'Secreta123']);
        $nobody->companies()->attach($this->demo->id, ['role_id' => $role->id, 'active' => true]);
        $this->assertSame([], $this->keys($nobody));

        // Agotado: pasa de «bajo el mínimo» a «agotado».
        ProductStock::where('product_id', $product->id)->update(['quantity' => 0]);
        $keys = $this->keys($this->admin);
        $this->assertContains('out', $keys);
        $this->assertNotContains('low', $keys);

        // Repuesto: desaparece solo.
        ProductStock::where('product_id', $product->id)->update(['quantity' => 50]);
        $keys = $this->keys($this->admin);
        $this->assertNotContains('out', $keys);
        $this->assertNotContains('low', $keys);

        // Sin el módulo de inventario en el plan, tampoco.
        ProductStock::where('product_id', $product->id)->update(['quantity' => 1]);
        $features = array_values(array_diff($this->demo->effectiveFeatures(), ['inventario']));
        $this->demo->subscription->update(['features_override' => $features]);
        $this->demo->refresh();
        $this->assertNotContains('low', $this->keys($this->admin));
    }

    public function test_la_campana_se_ve_en_la_barra_y_el_panel_lista_pendientes_y_novedades(): void
    {
        $this->product(1);
        SystemUpdate::create(['title' => 'Nuevo: reportes por doctor', 'body' => 'Mira la producción de cada uno.', 'icon' => 'bi-stars', 'published_at' => now()->subMinute()]);
        SystemUpdate::create(['title' => 'Borrador secreto', 'icon' => 'bi-stars']);
        $this->admin->forceFill(['updates_seen_at' => now()->subDay()])->save();

        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertSee('id="bell"', false)
            ->assertSee('data-bell-badge', false);

        $panel = $this->actingAs($this->admin)->getJson('/notificaciones/panel')->assertOk();
        $this->assertGreaterThanOrEqual(2, $panel->json('badge'));   // stock bajo + 1 novedad
        $html = $panel->json('html');
        $this->assertStringContainsString('Productos bajo el stock mínimo', $html);
        $this->assertStringContainsString('Nuevo: reportes por doctor', $html);
        $this->assertStringContainsString('is-unread', $html);
        $this->assertStringNotContainsString('Borrador secreto', $html);

        // Al abrirla, la novedad deja de contar; el pendiente sigue hasta resolverse.
        $before = $panel->json('badge');
        $this->actingAs($this->admin)->postJson('/notificaciones/vistas')->assertOk()->assertJson(['badge' => $before - 1]);
        $this->assertSame(0, SystemUpdate::unreadCountFor($this->admin->fresh(), $this->demo));
    }

    public function test_una_novedad_de_modulo_solo_la_ven_los_planes_con_ese_modulo(): void
    {
        SystemUpdate::create(['title' => 'Novedad del laboratorio', 'icon' => 'bi-stars', 'module' => 'laboratorio', 'published_at' => now()->subMinute()]);
        $this->admin->forceFill(['updates_seen_at' => now()->subDay()])->save();

        $this->assertTrue($this->demo->planAllows('laboratorio'));
        $this->assertSame(1, SystemUpdate::unreadCountFor($this->admin, $this->demo));

        $this->demo->subscription->update(['features_override' => ['agenda']]);
        $this->demo->refresh();
        $this->assertSame(0, SystemUpdate::unreadCountFor($this->admin, $this->demo));
    }

    public function test_los_scripts_de_novedades_se_pueden_ejecutar_dos_veces_sin_duplicar(): void
    {
        $scripts = glob(database_path('sql/novedades/*.sql'));
        $this->assertNotEmpty($scripts);
        foreach ($scripts as $script) {
            DB::unprepared(file_get_contents($script));
        }
        $once = SystemUpdate::count();
        foreach ($scripts as $script) {
            DB::unprepared(file_get_contents($script));
        }

        $this->assertGreaterThanOrEqual(6, $once);
        $this->assertSame($once, SystemUpdate::count());
        $this->assertSame($once, SystemUpdate::published()->count());
        $this->assertTrue(SystemUpdate::where('slug', '2026-12-campana-notificaciones')->exists());
    }

    public function test_solo_el_superadmin_administra_las_novedades(): void
    {
        $this->actingAs($this->admin)->get('/admin/novedades')->assertForbidden();
        $this->actingAs($this->admin)->post('/admin/novedades', ['title' => 'x', 'icon' => 'bi-stars'])->assertForbidden();

        $super = User::where('email', 'superadmin@dexi.test')->firstOrFail();
        $this->actingAs($super)->get('/admin/novedades')->assertOk()->assertSee('Novedades de Dexi');

        $this->actingAs($super)->post('/admin/novedades', ['title' => 'Nuevo: odontograma en la app', 'body' => 'Ya está.', 'icon' => 'bi-phone', 'module' => '', 'publish' => '1'])
            ->assertRedirect()->assertSessionHas('success');
        $update = SystemUpdate::firstOrFail();
        $this->assertSame('nuevo-odontograma-en-la-app', $update->slug);
        $this->assertNotNull($update->published_at);

        // Editar sin publicar la deja como borrador.
        $this->actingAs($super)->put("/admin/novedades/{$update->id}", ['title' => 'Nuevo: odontograma', 'icon' => 'bi-phone', 'publish' => '0'])->assertRedirect();
        $this->assertTrue($update->fresh()->isDraft());

        // Un error de validación reabre el modal.
        $this->actingAs($super)->from('/admin/novedades')->followingRedirects()
            ->post('/admin/novedades', ['_modal' => 'newUpdate', 'title' => '', 'icon' => 'bi-stars'])
            ->assertSee('data-reopen', false);

        $this->actingAs($super)->delete("/admin/novedades/{$update->id}")->assertRedirect();
        $this->assertSame(0, SystemUpdate::count());
    }

    public function test_la_api_devuelve_pendientes_con_su_pantalla_y_novedades(): void
    {
        $this->product(1);
        SystemUpdate::create(['title' => 'Nuevo en la app', 'icon' => 'bi-phone', 'published_at' => now()->subMinute()]);
        $this->admin->forceFill(['updates_seen_at' => now()->subDay()])->save();
        $token = $this->admin->createToken('test')->plainTextToken;
        $headers = ['Authorization' => "Bearer {$token}", 'X-Company-Id' => $this->demo->id];

        $response = $this->getJson('/api/v1/notifications', $headers)->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('updates.0.title', 'Nuevo en la app')
            ->assertJsonPath('updates.0.unread', true);
        $low = collect($response->json('alerts'))->firstWhere('key', 'low');
        $this->assertSame('inventory', $low['section']);
        $this->assertArrayNotHasKey('url', $low);

        $this->postJson('/api/v1/notifications/seen', [], $headers)->assertOk();
        $this->getJson('/api/v1/notifications', $headers)->assertJsonPath('unread', 0);
    }
}
