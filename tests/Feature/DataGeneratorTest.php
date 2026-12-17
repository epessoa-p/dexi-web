<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\CashSession;
use App\Models\Company;
use App\Models\Expense;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Personal;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use App\Support\Tenancy;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Generador de datos de prueba: solo el superadmin, en el rango de fechas,
 * con personal al azar y pasando por los servicios reales (caja y stock cuadran).
 */
class DataGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected Company $demo;

    protected User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->demo = Company::where('ruc', '1000000001')->firstOrFail();
        $this->super = User::where('is_super_admin', true)->firstOrFail();

        app(Tenancy::class)->runFor($this->demo->id, function () {
            Personal::create(['full_name' => 'Ana Ruiz', 'active' => true, 'attends_patients' => true]);
            Personal::create(['full_name' => 'Carlos Méndez', 'active' => true, 'attends_patients' => true]);
            Product::create(['name' => 'Guantes de nitrilo', 'unit' => 'par', 'purchase_price' => 0.6, 'min_stock' => 10, 'active' => true]);
        });
    }

    public function test_solo_el_superadmin_entra(): void
    {
        $admin = User::where('email', 'admin@clinicademo.test')->firstOrFail();
        $this->actingAs($admin)->get(route('data-generator.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('data-generator.store'), [])->assertForbidden();

        $this->actingAs($this->super)->get(route('data-generator.index'))
            ->assertOk()->assertSee('Generar datos')->assertSee('Marcar todo')->assertSee($this->demo->name);
    }

    public function test_genera_todo_en_el_rango_con_personal_al_azar(): void
    {
        $from = now()->subDays(20)->toDateString();
        $to = now()->toDateString();

        $this->actingAs($this->super)->post(route('data-generator.store'), [
            'company_id' => $this->demo->id,
            'from' => $from,
            'to' => $to,
            'types' => ['patients', 'appointments', 'sales', 'purchases', 'expenses', 'lab_orders'],
            'quantity' => ['patients' => 5, 'appointments' => 8, 'sales' => 12, 'purchases' => 3, 'expenses' => 4, 'lab_orders' => 3],
        ])->assertRedirect(route('data-generator.index'))->assertSessionHas('success');

        $results = session('generated')['results'];
        foreach ($results as $type => $row) {
            $this->assertSame($row['requested'], $row['created'], "{$type}: " . implode(' | ', $row['errors']));
        }

        // El superadmin sigue siendo quien navega.
        $this->assertSame($this->super->id, auth()->id());

        app(Tenancy::class)->runFor($this->demo->id, function () use ($from, $to) {
            $this->assertSame(5, Patient::count());
            $this->assertSame(8, Appointment::count());
            $this->assertSame(12, Sale::count());
            $this->assertSame(3, Purchase::count());
            $this->assertSame(4, Expense::count());
            $this->assertSame(3, LabOrder::count());

            // Fechas dentro del rango.
            $this->assertSame(0, Sale::where(fn ($q) => $q->where('created_at', '<', $from)->orWhere('created_at', '>', now()->endOfDay()))->count());
            $this->assertTrue(Appointment::min('starts_at') >= $from);

            // Las ventas las atiende el personal de la clínica.
            $staff = Personal::pluck('id');
            $this->assertSame(0, Sale::whereNotIn('personal_id', $staff)->count());

            // Cada día de ventas abrió y cerró su turno de caja, cuadrado.
            if (CashSession::exists()) {
                $this->assertSame(0, CashSession::where('status', 'open')->count());
                $this->assertSame(0, CashSession::where('difference', '!=', 0)->count());
            }
        });
    }

    public function test_lo_que_no_admite_futuro_se_avisa(): void
    {
        $this->actingAs($this->super)->post(route('data-generator.store'), [
            'company_id' => $this->demo->id,
            'from' => now()->addDays(5)->toDateString(),
            'to' => now()->addDays(10)->toDateString(),
            'types' => ['sales', 'appointments'],
            'quantity' => ['sales' => 3, 'appointments' => 4],
        ])->assertRedirect();

        $results = session('generated')['results'];
        $this->assertSame(0, $results['sales']['created']);
        $this->assertNotEmpty($results['sales']['errors']);
        $this->assertSame(4, $results['appointments']['created']);

        app(Tenancy::class)->runFor($this->demo->id, function () {
            $this->assertSame(4, Appointment::whereIn('status', ['agendada', 'confirmada'])->count());
        });
    }
}
