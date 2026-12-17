<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\LabOrder;
use App\Models\PatientFollowup;
use App\Models\Personal;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * «Requiere atención» de la campana: lo pendiente se calcula en vivo, así que
 * no hay que marcarlo como leído — desaparece solo cuando se resuelve.
 *
 * Cada grupo respeta el plan de la clínica y los permisos de quien mira.
 * Se cachea un minuto por persona para no repetir las consultas en cada página.
 */
class Alerts
{
    public const CACHE_SECONDS = 60;

    private const TONE_ORDER = ['danger' => 0, 'warning' => 1, 'info' => 2];

    /**
     * @return list<array{key: string, icon: string, tone: string, title: string, hint: ?string, count: int, url: string, section: ?string}>
     */
    public static function for(User $user, ?Company $company): array
    {
        if (! $company) {
            return [];
        }

        return Cache::remember(self::key($user, $company), self::CACHE_SECONDS, fn () => self::compute($user, $company));
    }

    public static function forget(User $user, Company $company): void
    {
        Cache::forget(self::key($user, $company));
    }

    protected static function key(User $user, Company $company): string
    {
        return "alerts:{$company->id}:{$user->id}";
    }

    protected static function compute(User $user, Company $company): array
    {
        $can = fn (string $module, string $permission) => $company->planAllows($module) && $user->hasPermissionInCompany($permission, $company);
        $today = today();
        $alerts = [];

        // `section` = pantalla de la app móvil que lo resuelve (null si no tiene).
        $add = function (string $key, string $icon, string $tone, int $count, string $title, string $url, ?string $hint = null, ?string $section = null) use (&$alerts) {
            if ($count > 0) {
                $alerts[] = compact('key', 'icon', 'tone', 'title', 'hint', 'count', 'url', 'section');
            }
        };

        // ── Inventario ──────────────────────────────────────────────────────
        if ($can('inventario', 'products.view')) {
            $stock = '(select coalesce(sum(quantity), 0) from product_stocks where product_stocks.product_id = products.id)';

            $add('out', 'bi-box-seam', 'danger',
                Product::where('active', true)->lowStock()->whereRaw("$stock <= 0")->count(),
                'Productos agotados', route('products.index', ['filter' => 'bajo']), 'Tienen stock mínimo y ya no queda', 'inventory');
            $add('low', 'bi-graph-down-arrow', 'warning',
                Product::where('active', true)->lowStock()->whereRaw("$stock > 0")->count(),
                'Productos bajo el stock mínimo', route('products.index', ['filter' => 'bajo']), 'Conviene reponerlos', 'inventory');
            $add('expired', 'bi-calendar-x', 'danger',
                ProductBatch::available()->whereNotNull('expires_at')->where('expires_at', '<', $today)->count(),
                'Lotes vencidos con stock', route('products.index', ['filter' => 'vencer']), 'Retíralos de uso', 'inventory');
            $add('expiring', 'bi-hourglass-split', 'info',
                ProductBatch::expiring()->where('expires_at', '>=', $today)->count(),
                'Lotes por vencer en '.ProductBatch::EXPIRY_WARNING_DAYS.' días', route('products.index', ['filter' => 'vencer']), null, 'inventory');
        }

        // ── Agenda ──────────────────────────────────────────────────────────
        if ($can('agenda', 'appointments.view')) {
            $mine = Personal::where('user_id', $user->id)->pluck('id');

            $add('waiting', 'bi-door-open', 'warning',
                Appointment::onDate(now())->where('status', 'en_espera')
                    ->where(fn ($q) => $q->whereIn('personal_id', $mine)->orWhereNull('personal_id'))->count(),
                'Pacientes en sala de espera', route('appointments.today'), $mine->isNotEmpty() ? 'Tuyos o sin profesional asignado' : 'Sin profesional asignado', 'waiting');

            if ($mine->isNotEmpty()) {
                $add('next_mine', 'bi-clock', 'info',
                    Appointment::whereIn('personal_id', $mine)->whereIn('status', ['agendada', 'confirmada'])
                        ->whereBetween('starts_at', [now(), now()->addHours(2)])->count(),
                    'Tus citas en las próximas 2 horas', route('appointments.today'), null, 'agenda');
            }

            if ($user->hasPermissionInCompany('appointments.edit', $company)) {
                $add('unconfirmed', 'bi-telephone', 'warning',
                    Appointment::where('status', 'agendada')
                        ->whereBetween('starts_at', [now(), now()->addDay()->endOfDay()])->count(),
                    'Citas sin confirmar para hoy y mañana', route('appointments.index'), 'Llama o escribe al paciente', 'agenda');
            }
        }

        // ── Laboratorio y seguimientos ──────────────────────────────────────
        if ($can('laboratorio', 'lab_orders.view')) {
            $add('lab_late', 'bi-gem', 'danger',
                LabOrder::whereIn('status', ['enviado', 'en_proceso'])->whereNotNull('due_at')->where('due_at', '<', $today)->count(),
                'Trabajos de laboratorio atrasados', route('lab-orders.index'), 'Pasó la fecha comprometida', 'labOrders');
        }

        if ($can('recordatorios', 'communications.view')) {
            $add('followups', 'bi-arrow-repeat', 'warning',
                PatientFollowup::pending()->where('due_date', '<=', $today)->count(),
                'Seguimientos y controles vencidos', route('communications.followups'), 'Pacientes que debían volver', 'followups');
        }

        // ── Cobros y pagos ──────────────────────────────────────────────────
        if ($can('ventas', 'receivables.view')) {
            $add('receivables', 'bi-cash-coin', 'warning',
                Sale::receivable()->whereNotNull('due_date')->where('due_date', '<', $today)->count(),
                'Cobros vencidos', route('receivables.index'), 'Ventas con saldo y fecha de pago pasada', 'receivables');
        }

        if ($can('compras', 'purchases.view')) {
            $add('payables', 'bi-truck', 'warning',
                Purchase::payable()->whereNotNull('due_date')->where('due_date', '<', $today)->count(),
                'Pagos a proveedores vencidos', route('purchases.payables'), 'Compras con saldo y fecha de pago pasada');
        }

        usort($alerts, fn ($a, $b) => self::TONE_ORDER[$a['tone']] <=> self::TONE_ORDER[$b['tone']]);

        return $alerts;
    }
}
