<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Actividad de las clínicas para el superadmin: quién inició sesión, cuándo
 * usaron cada clínica por última vez y cuál fue su último registro.
 * Nunca rompe la petición que la registra.
 */
class Activity
{
    /** Cada cuánto se vuelve a escribir el «último acceso» (para no escribir en cada clic). */
    public const TOUCH_MINUTES = 5;

    /**
     * Tablas que cuentan como «registro» de una clínica: tabla => [qué es, ícono].
     * Se miran con DB::table (sin el filtro por clínica) y por company_id.
     */
    public const RECORDS = [
        'patients' => ['Paciente registrado', 'bi-person-plus'],
        'appointments' => ['Cita agendada', 'bi-calendar-plus'],
        'consultations' => ['Consulta', 'bi-clipboard2-pulse'],
        'treatment_plans' => ['Plan de tratamiento', 'bi-clipboard2-check'],
        'sales' => ['Venta', 'bi-receipt'],
        'expenses' => ['Gasto', 'bi-wallet2'],
        'purchases' => ['Compra', 'bi-bag-check'],
        'lab_orders' => ['Trabajo de laboratorio', 'bi-gem'],
        'stock_movements' => ['Movimiento de inventario', 'bi-arrow-down-up'],
        'communications' => ['Mensaje enviado', 'bi-whatsapp'],
    ];

    public static function login(User $user, ?string $ip, string $via): void
    {
        try {
            $user->forceFill([
                'last_login_at' => Carbon::now('UTC'),
                'last_login_ip' => $ip,
                'last_login_via' => $via,
            ])->saveQuietly();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** La persona está usando esta clínica (como mucho una escritura cada 5 minutos). */
    public static function touch(User $user, ?int $companyId): void
    {
        if (! $companyId || $user->is_super_admin) {
            return;
        }

        try {
            $now = now();
            DB::table('company_user')
                ->where('company_id', $companyId)->where('user_id', $user->id)
                ->where(fn ($q) => $q->whereNull('last_seen_at')->orWhere('last_seen_at', '<', $now->copy()->subMinutes(self::TOUCH_MINUTES)))
                ->update(['last_seen_at' => $now]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Inicio de sesión (guardado en UTC) en la zona horaria de la página. */
    public static function loginTime(User $user): ?Carbon
    {
        $raw = $user->getRawOriginal('last_login_at');

        return $raw ? Carbon::parse($raw, 'UTC')->setTimezone(config('app.timezone')) : null;
    }

    /**
     * Último registro de cada módulo y cuántos hay (en total y en 30 días).
     *
     * @return array{latest: ?array, modules: list<array{table: string, label: string, icon: string, last: ?Carbon, total: int, recent: int}>}
     */
    public static function records(Company $company): array
    {
        $since = now()->subDays(30);
        $modules = [];

        foreach (self::RECORDS as $table => [$label, $icon]) {
            if (! \Illuminate\Support\Facades\Schema::hasTable($table)) {
                continue;
            }
            $row = DB::table($table)->where('company_id', $company->id)
                ->selectRaw('max(created_at) as last, count(*) as total, sum(case when created_at >= ? then 1 else 0 end) as recent', [$since])
                ->first();
            $modules[] = [
                'table' => $table,
                'label' => $label,
                'icon' => $icon,
                'last' => $row?->last ? Carbon::parse($row->last) : null,
                'total' => (int) ($row->total ?? 0),
                'recent' => (int) ($row->recent ?? 0),
            ];
        }

        $latest = collect($modules)->filter(fn ($m) => $m['last'])->sortByDesc('last')->first();

        return ['latest' => $latest, 'modules' => $modules];
    }
}
