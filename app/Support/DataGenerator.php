<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Caja;
use App\Models\CashSession;
use App\Models\Company;
use App\Models\ExpenseCategory;
use App\Models\FinanceAccount;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\PaymentMethod;
use App\Models\Personal;
use App\Models\Procedure;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Datos de prueba para una clínica (solo el superadmin): pacientes, citas,
 * ventas, compras, gastos y trabajos de laboratorio en un rango de fechas.
 *
 * Todo pasa por los mismos servicios que usa la app (Sales, Purchases,
 * Expenses, LabOrders), así que la caja, el stock, las cuentas y las
 * comisiones cuadran. Cada registro se crea «en su fecha» (el reloj se mueve
 * a ese momento) y lo registra una persona de la clínica elegida al azar; el
 * profesional que atendió también sale al azar.
 */
final class DataGenerator
{
    /** tipo => [etiqueta, ícono, ¿admite fechas futuras?] */
    public const TYPES = [
        'patients' => ['Pacientes', 'bi-people', false],
        'appointments' => ['Citas', 'bi-calendar-week', true],
        'sales' => ['Ventas y cobros', 'bi-receipt', false],
        'purchases' => ['Compras', 'bi-cart3', false],
        'expenses' => ['Gastos', 'bi-wallet2', false],
        'lab_orders' => ['Trabajos de laboratorio', 'bi-box2-heart', false],
    ];

    public const MAX_PER_TYPE = 300;

    private const FIRST_F = ['María', 'Lucía', 'Camila', 'Valeria', 'Daniela', 'Sofía', 'Gabriela', 'Paola', 'Carla', 'Andrea', 'Fernanda', 'Natalia', 'Rosa', 'Patricia', 'Silvia', 'Jimena'];
    private const FIRST_M = ['Jorge', 'Luis', 'Carlos', 'Andrés', 'Diego', 'Roberto', 'Marcelo', 'Fernando', 'Javier', 'Ricardo', 'Mauricio', 'Sergio', 'Pablo', 'Rodrigo', 'Hugo', 'Iván'];
    private const LAST = ['Rojas', 'Mendoza', 'Gutiérrez', 'Flores', 'Vargas', 'Suárez', 'Chávez', 'Ortiz', 'Arteaga', 'Salvatierra', 'Mamani', 'Quispe', 'Justiniano', 'Paz', 'Ribera', 'Antelo', 'Soliz', 'Montaño', 'Vaca', 'Núñez'];
    private const OCCUPATIONS = ['Estudiante', 'Comerciante', 'Contador', 'Ingeniero', 'Docente', 'Abogado', 'Enfermera', 'Jubilado', 'Ama de casa', 'Chofer', 'Arquitecto', null];
    private const FALLBACK_SERVICES = ['Consulta y diagnóstico' => 100, 'Profilaxis' => 200, 'Resina de una cara' => 180, 'Extracción simple' => 200, 'Radiografía periapical' => 40];

    private Company $company;
    private Carbon $from;
    private Carbon $to;
    private ?User $operator;
    private Carbon $realNow;
    /** @var Collection<int, User> */
    private Collection $members;
    /** @var Collection<int, Personal> */
    private Collection $professionals;

    /**
     * @param  array<string, int>  $quantities  tipo => cantidad
     * @return array<string, array{label: string, requested: int, created: int, errors: array<int, string>}>
     */
    public static function run(Company $company, Carbon|string $from, Carbon|string $to, array $quantities): array
    {
        $generator = new self;

        return $generator->generate($company, $from, $to, $quantities);
    }

    private function generate(Company $company, Carbon|string $from, Carbon|string $to, array $quantities): array
    {
        $previousTimezone = date_default_timezone_get();
        $previousConfigTimezone = config('app.timezone');
        $timezone = settings()->get('regional.timezone', 'America/La_Paz', $company->id) ?: 'America/La_Paz';
        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);

        $this->company = $company;
        $this->operator = auth()->user();
        $this->realNow = Carbon::now();
        $this->from = Carbon::parse($from)->startOfDay();
        $this->to = Carbon::parse($to)->endOfDay();

        $results = [];
        try {
            app(Tenancy::class)->runFor($company->id, function () use ($quantities, &$results) {
                $this->members = $this->company->users()->where('users.active', true)
                    ->where('users.is_super_admin', false)->wherePivot('active', true)->get();
                $this->professionals = Personal::professionals()->get();
                if ($this->professionals->isEmpty()) {
                    $this->professionals = Personal::where('active', true)->get();
                }

                // Los pacientes van primero: las demás cosas los usan.
                foreach (array_keys(self::TYPES) as $type) {
                    $count = min(max((int) ($quantities[$type] ?? 0), 0), self::MAX_PER_TYPE);
                    if ($count > 0) {
                        $results[$type] = $this->generateType($type, $count);
                    }
                }
            });
        } finally {
            Carbon::setTestNow();
            if ($this->operator) {
                auth()->setUser($this->operator);
            }
            config(['app.timezone' => $previousConfigTimezone]);
            date_default_timezone_set($previousTimezone);
            foreach ($company->users()->get() as $member) {
                Alerts::forget($member, $company);
            }
        }

        return $results;
    }

    /** @return array{label: string, requested: int, created: int, errors: array<int, string>} */
    private function generateType(string $type, int $count): array
    {
        $result = ['label' => self::TYPES[$type][0], 'requested' => $count, 'created' => 0, 'errors' => []];
        $moments = $this->moments($count, self::TYPES[$type][2]);

        if ($moments === []) {
            $result['errors'][] = 'El rango de fechas está en el futuro: este tipo solo admite fechas hasta hoy.';

            return $result;
        }

        try {
            $result['created'] = match ($type) {
                'patients' => $this->patients($moments, $result['errors']),
                'appointments' => $this->appointments($moments, $result['errors']),
                'sales' => $this->sales($moments, $result['errors']),
                'purchases' => $this->purchases($moments, $result['errors']),
                'expenses' => $this->expenses($moments, $result['errors']),
                'lab_orders' => $this->labOrders($moments, $result['errors']),
            };
        } catch (ValidationException $e) {
            $result['errors'][] = collect($e->errors())->flatten()->first() ?? $e->getMessage();
        } finally {
            Carbon::setTestNow();
        }
        $result['errors'] = array_values(array_unique($result['errors']));

        return $result;
    }

    // ── Cada tipo ──────────────────────────────────────────────────────────

    /** @param  array<int, Carbon>  $moments */
    private function patients(array $moments, array &$errors): int
    {
        $branch = Stock::defaultBranch();
        foreach ($moments as $moment) {
            $this->at($moment);
            $this->createPatient($branch);
        }

        return count($moments);
    }

    /** @param  array<int, Carbon>  $moments */
    private function appointments(array $moments, array &$errors): int
    {
        if ($this->professionals->isEmpty()) {
            throw ValidationException::withMessages(['personal' => 'La clínica no tiene personal: crea al menos un profesional.']);
        }
        $patients = $this->ensurePatients();
        $procedures = Procedure::where('active', true)->get();
        $branch = Stock::defaultBranch();
        $realNow = $this->realNow;

        foreach ($moments as $moment) {
            $procedure = $procedures->isNotEmpty() ? $procedures->random() : null;
            $starts = $moment->copy()->minute([0, 15, 30, 45][array_rand([0, 1, 2, 3])])->second(0);
            $past = $starts->lt($realNow);
            $status = $past
                ? $this->pick(['atendida' => 70, 'no_asistio' => 15, 'cancelada' => 15])
                : $this->pick(['agendada' => 60, 'confirmada' => 40]);

            // Se agendó unos días antes (nunca después de hoy).
            $this->at($starts->copy()->subDays(random_int(1, 10))->setTime(random_int(8, 18), random_int(0, 59))->min($realNow));
            $appointment = Appointment::create([
                'branch_id' => $branch->id,
                'patient_id' => $patients->random()->id,
                'personal_id' => $this->professionals->random()->id,
                'procedure_id' => $procedure?->id,
                'starts_at' => $starts,
                'ends_at' => $starts->copy()->addMinutes($procedure?->duration_minutes ?: 30),
                'status' => $status,
                'confirmed_at' => in_array($status, ['confirmada', 'atendida'], true) ? $starts->copy()->subDay() : null,
                'arrived_at' => $status === 'atendida' ? $starts->copy()->subMinutes(random_int(2, 15)) : null,
                'started_at' => $status === 'atendida' ? $starts->copy()->addMinutes(random_int(0, 10)) : null,
                'finished_at' => $status === 'atendida' ? $starts->copy()->addMinutes($procedure?->duration_minutes ?: 30) : null,
                'cancelled_at' => $status === 'cancelada' ? $starts->copy()->subHours(random_int(2, 30)) : null,
                'cancel_reason' => $status === 'cancelada' ? collect(['El paciente pidió reprogramar', 'Viaje', 'Enfermedad', 'Sin motivo'])->random() : null,
                'created_by' => auth()->id(),
            ]);
            $appointment->logs()->create(['action' => 'creada']);
        }

        return count($moments);
    }

    /** @param  array<int, Carbon>  $moments */
    private function sales(array $moments, array &$errors): int
    {
        PaymentMethod::ensureDefaults();
        $patients = $this->ensurePatients();
        $procedures = Procedure::where('active', true)->where('price', '>', 0)->get();
        $methods = PaymentMethod::where('active', true)->get();
        $cash = $methods->firstWhere('type', 'cash') ?? $methods->first();
        $created = 0;

        // Con caja, cada día tiene su turno: se abre a las 8 y se cierra con el arqueo exacto.
        foreach (collect($moments)->groupBy(fn (Carbon $m) => $m->toDateString()) as $day => $dayMoments) {
            $session = Cash::enabled() ? $this->openDay(Carbon::parse($day)) : null;

            foreach ($dayMoments as $moment) {
                $this->at($moment);
                try {
                    $lines = [];
                    foreach (range(1, $this->pick([1 => 60, 2 => 30, 3 => 10])) as $_) {
                        $lines[] = $procedures->isNotEmpty()
                            ? ['source' => 'free', 'procedure_id' => $procedures->random()->id]
                            : ['source' => 'free', 'description' => $name = array_rand(self::FALLBACK_SERVICES), 'unit_price' => self::FALLBACK_SERVICES[$name]];
                    }
                    $total = $procedures->isNotEmpty()
                        ? collect($lines)->sum(fn ($l) => (float) $procedures->firstWhere('id', $l['procedure_id'])->price)
                        : collect($lines)->sum('unit_price');

                    // 70 % se paga todo; el resto deja saldo (a veces sin adelanto).
                    $credit = random_int(1, 100) > 70;
                    $paying = $credit ? round($total * [0, 0.3, 0.5][array_rand([0, 1, 2])], 2) : $total;
                    $method = random_int(1, 100) <= 55 ? $cash : $methods->random();

                    Sales::create([
                        'patient_id' => $patients->random()->id,
                        'personal_id' => $this->professionals->isNotEmpty() ? $this->professionals->random()->id : null,
                        'cash_session_id' => $session?->id,
                        'items' => $lines,
                        'payments' => $paying > 0 ? [['payment_method_id' => $method->id, 'amount' => $paying,
                            'reference' => $method->requires_reference || $method->type !== 'cash' ? (string) random_int(100000, 999999) : null]] : [],
                        'due_date' => $credit ? $moment->copy()->addDays(random_int(7, 30))->toDateString() : null,
                    ]);
                    $created++;
                } catch (ValidationException $e) {
                    $errors[] = collect($e->errors())->flatten()->first();
                }
            }

            if ($session) {
                $this->at($dayMoments->max()->copy()->addMinutes(random_int(20, 90)));
                Cash::close($session->fresh(), $session->fresh()->expectedCash(), 'Cierre de datos generados');
            }
        }

        return $created;
    }

    /** @param  array<int, Carbon>  $moments */
    private function purchases(array $moments, array &$errors): int
    {
        $products = Product::where('active', true)->get();
        if ($products->isEmpty()) {
            throw ValidationException::withMessages(['products' => 'La clínica no tiene productos en el inventario: crea algunos para generar compras.']);
        }
        $supplier = Supplier::where('active', true)->inRandomOrder()->first()
            ?? Supplier::create(['name' => 'Depósito Dental', 'contact_name' => 'Ventas', 'active' => true]);
        $suppliers = Supplier::where('active', true)->get();
        $created = 0;

        foreach ($moments as $moment) {
            $this->at($moment);
            try {
                $items = $products->shuffle()->take(random_int(1, min(4, $products->count())))->map(fn (Product $p) => [
                    'product_id' => $p->id,
                    'quantity' => random_int(2, 30),
                    'unit_cost' => (float) $p->purchase_price > 0 ? (float) $p->purchase_price : random_int(5, 120),
                    'lot' => $p->track_batches ? 'L' . random_int(1000, 9999) : null,
                    'expires_at' => $p->track_batches ? $moment->copy()->addMonths(random_int(6, 24))->toDateString() : null,
                ])->values()->all();
                $total = collect($items)->sum(fn ($i) => $i['quantity'] * $i['unit_cost']);
                $paid = random_int(1, 100) <= 50;

                Purchases::create([
                    'supplier_id' => ($suppliers->isNotEmpty() ? $suppliers->random() : $supplier)->id,
                    'purchased_at' => $moment->toDateString(),
                    'document_number' => (string) random_int(1000, 99999),
                    'due_date' => $paid ? null : $moment->copy()->addDays(30)->toDateString(),
                    'receive_now' => random_int(1, 100) <= 85,
                    'items' => $items,
                ] + ($paid ? ['pay_amount' => round($total, 2)] + $this->moneySource($total) : []));
                $created++;
            } catch (ValidationException $e) {
                $errors[] = collect($e->errors())->flatten()->first();
            }
        }

        return $created;
    }

    /** @param  array<int, Carbon>  $moments */
    private function expenses(array $moments, array &$errors): int
    {
        ExpenseCategory::ensureDefaults();
        $categories = ExpenseCategory::selectable()->get();
        $suppliers = Supplier::where('active', true)->get();
        $staff = Personal::where('active', true)->get();
        $created = 0;

        foreach ($moments as $moment) {
            $this->at($moment);
            try {
                $category = $categories->filter(fn (ExpenseCategory $c) => match ($c->group) {
                    'proveedor' => $suppliers->isNotEmpty(),
                    'personal' => $staff->isNotEmpty(),
                    default => true,
                })->random();
                $amount = match ($category->group) {
                    'basico' => random_int(80, 900),
                    'proveedor' => random_int(150, 2500),
                    'personal' => random_int(500, 4000),
                    default => random_int(15, 300),
                };
                $supplier = $category->group === 'proveedor' ? $suppliers->random() : null;
                $person = $category->group === 'personal' ? $staff->random() : null;

                Expenses::register([
                    'expense_category_id' => $category->id,
                    'supplier_id' => $supplier?->id,
                    'personal_id' => $person?->id,
                    'concept' => $category->group === 'general' ? $category->name . ' · ' . $moment->translatedFormat('d M') : null,
                    'amount' => $amount,
                    'spent_at' => $moment->toDateString(),
                    'reference' => random_int(1, 100) <= 40 ? 'F-' . random_int(1000, 99999) : null,
                ] + $this->moneySource($amount));
                $created++;
            } catch (ValidationException $e) {
                $errors[] = collect($e->errors())->flatten()->first();
            }
        }

        return $created;
    }

    /** @param  array<int, Carbon>  $moments */
    private function labOrders(array $moments, array &$errors): int
    {
        $patients = $this->ensurePatients();
        $lab = Supplier::where('active', true)->where('name', 'like', '%laborat%')->inRandomOrder()->first()
            ?? Supplier::where('active', true)->inRandomOrder()->first()
            ?? Supplier::create(['name' => 'Laboratorio Dental', 'contact_name' => 'Técnico dental', 'active' => true]);
        $realNow = $this->realNow;
        $created = 0;

        foreach ($moments as $moment) {
            $this->at($moment);
            try {
                $type = array_rand(LabOrder::WORK_TYPES);
                $due = $moment->copy()->addDays(random_int(4, 12));
                $order = LabOrders::create([
                    'patient_id' => $patients->random()->id,
                    'supplier_id' => $lab->id,
                    'personal_id' => $this->professionals->isNotEmpty() ? $this->professionals->random()->id : null,
                    'work_type' => $type,
                    'teeth' => (string) collect([11, 12, 14, 16, 21, 24, 26, 36, 37, 46, 47])->random(),
                    'material' => collect(LabOrder::MATERIALS)->random(),
                    'shade' => collect(['A1', 'A2', 'A3', 'B1', 'B2'])->random(),
                    'sent_at' => $moment->toDateString(),
                    'due_at' => $due->toDateString(),
                    'cost' => random_int(5, 60) * 10,
                ]);

                // Avanza según el tiempo que pasó: lo viejo ya se recibió o se instaló.
                $steps = $due->lt($realNow->copy()->startOfDay())
                    ? $this->pick(['recibido,instalado' => 55, 'recibido' => 20, 'en_proceso' => 15, '' => 10])
                    : $this->pick(['en_proceso' => 50, '' => 50]);
                $when = $moment->copy();
                foreach (array_filter(explode(',', $steps)) as $status) {
                    $when = $when->copy()->addDays(random_int(1, 4))->min($realNow);
                    $this->at($when);
                    LabOrders::setStatus($order, $status);
                }
                $created++;
            } catch (ValidationException $e) {
                $errors[] = collect($e->errors())->flatten()->first();
            }
        }

        return $created;
    }

    // ── Ayudas ─────────────────────────────────────────────────────────────

    /**
     * Momentos al azar dentro del rango, en horario de atención y en orden
     * (así la numeración sigue a las fechas).
     *
     * @return array<int, Carbon>
     */
    private function moments(int $count, bool $allowFuture): array
    {
        $now = $this->realNow;
        $to = $allowFuture ? $this->to->copy() : $this->to->copy()->min($now);
        if ($to->lt($this->from)) {
            return [];
        }

        $days = (int) $this->from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
        $moments = [];
        for ($i = 0; $i < $count; $i++) {
            $day = $this->from->copy()->addDays(random_int(0, $days - 1));
            if ($day->isSunday() && $days > 1) {
                $day->addDays($day->copy()->addDay()->lte($to) ? 1 : -1);
            }
            $moment = $day->setTime(random_int(8, 18), random_int(0, 59), random_int(0, 59));
            if (! $allowFuture && $moment->gt($now)) {
                $moment = $now->copy()->subMinutes(random_int(1, 120))->max($this->from);
            }
            $moments[] = $moment;
        }
        usort($moments, fn (Carbon $a, Carbon $b) => $a <=> $b);

        return $moments;
    }

    /** Mueve el reloj a ese momento y elige al azar quién lo registra. */
    private function at(Carbon $moment): void
    {
        Carbon::setTestNow($moment);
        $user = $this->members->isNotEmpty() ? $this->members->random() : $this->operator;
        if ($user) {
            auth()->setUser($user);
        }
    }

    /** @param  array<int|string, int>  $weights  valor => peso */
    private function pick(array $weights): int|string
    {
        $total = array_sum($weights);
        $roll = random_int(1, $total);
        foreach ($weights as $value => $weight) {
            if (($roll -= $weight) <= 0) {
                return $value;
            }
        }

        return array_key_first($weights);
    }

    /** @return Collection<int, Patient> */
    private function ensurePatients(): Collection
    {
        $patients = Patient::where('active', true)->get();
        if ($patients->isNotEmpty()) {
            return $patients;
        }

        $branch = Stock::defaultBranch();
        foreach (range(1, 10) as $_) {
            $this->at($this->from->copy()->setTime(random_int(8, 18), random_int(0, 59)));
            $this->createPatient($branch);
        }

        return Patient::where('active', true)->get();
    }

    private function createPatient(Branch $branch): Patient
    {
        $female = random_int(0, 1) === 1;
        $first = collect($female ? self::FIRST_F : self::FIRST_M)->random();
        $last = collect(self::LAST)->random() . ' ' . collect(self::LAST)->random();
        $minor = random_int(1, 100) <= 15;
        $phone = (string) random_int(6, 7) . random_int(1000000, 9999999);

        return Patient::create([
            'branch_id' => $branch->id,
            'number' => Patient::nextNumber(),
            'first_name' => $first,
            'last_name' => $last,
            'document_type' => 'CI',
            'document_number' => $minor ? null : (string) random_int(1000000, 9999999),
            'birth_date' => Carbon::today()->subYears($minor ? random_int(4, 16) : random_int(18, 78))->subDays(random_int(0, 364))->toDateString(),
            'gender' => $female ? 'F' : 'M',
            'occupation' => $minor ? 'Estudiante' : collect(self::OCCUPATIONS)->random(),
            'phone' => $minor ? null : $phone,
            'guardian_name' => $minor ? collect(self::FIRST_F)->random() . ' ' . explode(' ', $last)[0] : null,
            'guardian_relationship' => $minor ? 'Madre' : null,
            'guardian_phone' => $minor ? $phone : null,
            'referral_source' => collect(array_keys(Patient::REFERRAL_SOURCES))->random(),
            'conditions' => [],
            'active' => true,
            'created_by' => auth()->id(),
        ]);
    }

    /** Turno de caja del día, sobre la primera caja activa (si no hay, se crea «Caja recepción»). */
    private function openDay(Carbon $day): CashSession
    {
        $caja = Caja::where('active', true)->orderBy('id')->first()
            ?? Caja::create(['name' => 'Caja recepción', 'branch_id' => Stock::defaultBranch()->id, 'active' => true]);
        $this->at($day->copy()->setTime(7, random_int(45, 59)));

        // Directo (sin Cash::open): la caja puede tener hoy un turno real abierto, y este es de otro día.
        return CashSession::create([
            'company_id' => $caja->company_id,
            'caja_id' => $caja->id,
            'status' => 'open',
            'opened_by' => auth()->id(),
            'opened_at' => Carbon::now(),
            'opening_amount' => 200,
            'notes' => 'Turno de datos generados',
        ]);
    }

    /**
     * De dónde sale el dinero de un gasto o una compra: la cuenta con más
     * saldo (si no alcanza, se deposita lo que falta), o «por fuera» sin finanzas.
     *
     * @return array<string, mixed>
     */
    private function moneySource(float $amount): array
    {
        if (! $this->company->planAllows('finanzas')) {
            return ['source' => 'external'];
        }

        $account = FinanceAccount::where('active', true)->orderByDesc('balance')->first()
            ?? FinanceAccount::create(['name' => 'Cuenta principal', 'type' => 'banco', 'balance' => 0]);
        if ((float) $account->balance < $amount) {
            Treasury::move($account, 'ingreso', round($amount - (float) $account->balance + random_int(500, 3000), 2), 'Depósito',
                ['origin' => 'manual', 'occurred_on' => Carbon::now()->toDateString()]);
        }

        return ['source' => 'account', 'finance_account_id' => $account->id];
    }
}
