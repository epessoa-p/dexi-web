<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Company;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Formularios cortos en modales (Cajas, Consultorios, Proveedores) y selects
 * con buscador en las listas que crecen.
 */
class FormModalsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Company $demo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@clinicademo.test')->firstOrFail();
        $this->demo = Company::where('ruc', '1000000001')->firstOrFail();
    }

    private function as()
    {
        return $this->actingAs($this->admin)->withSession(['current_company_id' => $this->demo->id]);
    }

    public function test_cajas_se_crean_y_editan_en_un_modal_sobre_la_lista(): void
    {
        $this->as()->from(route('cajas.index'))->post(route('cajas.store'), ['_modal' => 'newCaja', 'name' => 'Caja 1', 'active' => '1'])
            ->assertRedirect(route('cajas.index'));
        $caja = Caja::withoutGlobalScopes()->where('company_id', $this->demo->id)->where('name', 'Caja 1')->firstOrFail();
        $this->assertTrue((bool) $caja->active);

        $this->as()->get(route('cajas.index'))->assertOk()
            ->assertSee('data-bs-target="#newCaja"', false)
            ->assertSee('id="newCaja"', false)
            ->assertSee('id="editCaja'.$caja->id.'"', false)
            ->assertDontSee(route('cajas.create'), false);

        // Error de validación: vuelve a la lista y el mismo modal se reabre con los errores.
        $html = $this->as()->from(route('cajas.index'))->followingRedirects()->post(route('cajas.store'), ['_modal' => 'newCaja', 'name' => ''])
            ->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="newCaja"[^>]*data-reopen/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="editCaja'.$caja->id.'"[^>]*data-reopen/', $html);

        // Desmarcar «activa» la desactiva (antes quedaba activa siempre).
        $this->as()->from(route('cajas.index'))->put(route('cajas.update', $caja), ['_modal' => 'editCaja'.$caja->id, 'name' => 'Caja mostrador'])
            ->assertRedirect(route('cajas.index'));
        $caja->refresh();
        $this->assertSame('Caja mostrador', $caja->name);
        $this->assertFalse((bool) $caja->active);
    }

    public function test_consultorios_y_proveedores_tambien_usan_modales(): void
    {
        $this->as()->get(route('branches.index'))->assertOk()->assertSee('id="newBranch"', false);

        $this->as()->get(route('suppliers.index'))->assertOk()->assertSee('id="newSupplier"', false);
        $this->as()->from(route('suppliers.index'))->post(route('suppliers.store'), ['_modal' => 'newSupplier', 'name' => 'Depósito Dental Sur', 'active' => '1'])
            ->assertRedirect();
        // (Los nombres de proveedor se guardan en mayúsculas.)
        $supplier = Supplier::withoutGlobalScopes()->where('company_id', $this->demo->id)->where('name', 'DEPÓSITO DENTAL SUR')->firstOrFail();
        $this->assertTrue((bool) $supplier->active);

        // Editar desde el modal de la ficha vuelve a la ficha.
        $this->as()->get(route('suppliers.show', $supplier))->assertOk()->assertSee('id="editSupplier"', false);
        $this->as()->from(route('suppliers.show', $supplier))
            ->put(route('suppliers.update', $supplier), ['_modal' => 'editSupplier', 'name' => 'Depósito Dental Sur SRL', 'active' => '1'])
            ->assertRedirect(route('suppliers.show', $supplier));
        $this->assertSame('DEPÓSITO DENTAL SUR SRL', $supplier->fresh()->name);

        // Las páginas de alta siguen existiendo (enlaces desde otros módulos).
        $this->as()->get(route('suppliers.create', ['return' => 'expense']))->assertOk()->assertSee('name="return" value="expense"', false);
        $this->as()->get(route('cajas.create'))->assertOk();
        $this->as()->get(route('branches.create'))->assertOk();
    }

    public function test_las_listas_largas_tienen_buscador(): void
    {
        // El script del buscador se carga en todas las páginas.
        $this->as()->get(route('dashboard'))->assertOk()
            ->assertSee('tom-select@2.3.1', false)
            ->assertSee('js/dexi-select.js', false);

        $this->as()->get(route('purchases.create'))->assertOk()->assertSee('<select data-search id="supplier_id"', false);
        $this->as()->get(route('expenses.create', ['group' => 'proveedor']))->assertOk()->assertSee('<select data-search name="supplier_id"', false);
        $this->as()->get(route('commissions.rules'))->assertOk()->assertSee('data-search id="r-new-proc"', false);
    }
}
