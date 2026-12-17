<?php

namespace App\Http\Controllers;

use App\Models\SystemUpdate;
use App\Support\Alerts;
use App\Support\Tenancy;
use Illuminate\Http\JsonResponse;

/**
 * Campana de notificaciones: lo que requiere atención en la clínica (en vivo)
 * y las novedades de Dexi (con «sin leer» hasta que la persona abre la campana).
 */
class NotificationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $company = app(Tenancy::class)->company();

        $seenSince = SystemUpdate::seenSince($user);
        // Al verlas aquí también quedan como vistas (se resaltan solo esta vez).
        $user->forceFill(['updates_seen_at' => now()])->save();

        return view('notifications.index', [
            'alerts' => Alerts::for($user, $company),
            'updates' => SystemUpdate::visibleTo($user, $company)->latest('published_at')->paginate(15),
            'seenSince' => $seenSince,
        ]);
    }

    /** Contenido del desplegable y número del globo, para refrescarlo sin recargar. */
    public function panel(): JsonResponse
    {
        $summary = self::summary();

        return response()->json([
            'badge' => $summary['badge'],
            'html' => request()->boolean('count_only') ? null : view('notifications.panel', $summary)->render(),
        ]);
    }

    /** La persona abrió la campana: las novedades dejan de contar como nuevas. */
    public function seen(): JsonResponse
    {
        auth()->user()->forceFill(['updates_seen_at' => now()])->save();

        return response()->json(['badge' => count(Alerts::for(auth()->user(), app(Tenancy::class)->company()))]);
    }

    /**
     * Lo que muestra la campana. El globo suma grupos de pendientes (cada uno
     * cuenta una vez, aunque tenga 40 productos) y novedades sin leer.
     *
     * @return array{alerts: array, updates: \Illuminate\Support\Collection, unread: int, badge: int, seenSince: \Illuminate\Support\Carbon}
     */
    public static function summary(): array
    {
        $user = auth()->user();
        $company = app(Tenancy::class)->company();
        $alerts = Alerts::for($user, $company);
        $unread = SystemUpdate::unreadCountFor($user, $company);

        return [
            'alerts' => $alerts,
            'updates' => SystemUpdate::visibleTo($user, $company)->latest('published_at')->limit(6)->get(),
            'unread' => $unread,
            'badge' => $unread + count($alerts),
            'seenSince' => SystemUpdate::seenSince($user),
        ];
    }
}
