<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\NotificationController as WebNotifications;
use App\Models\SystemUpdate;
use Illuminate\Http\JsonResponse;

/**
 * Campana de la app: los mismos pendientes y novedades que la web.
 * Cada pendiente trae `section`: la pantalla de la app que lo resuelve (o null).
 */
class NotificationController extends Controller
{
    public function index(): JsonResponse
    {
        $summary = WebNotifications::summary();
        $user = auth()->user();

        return response()->json([
            'badge' => $summary['badge'],
            'unread' => $summary['unread'],
            'alerts' => collect($summary['alerts'])->map(fn ($a) => collect($a)->except('url')->all())->values(),
            'updates' => $summary['updates']->map(fn (SystemUpdate $u) => [
                'id' => $u->id,
                'title' => $u->title,
                'body' => $u->body,
                'icon' => $u->icon,
                'published_at' => $u->published_at?->toIso8601String(),
                'unread' => $u->isUnreadFor($user),
            ])->values(),
        ]);
    }

    public function seen(): JsonResponse
    {
        auth()->user()->forceFill(['updates_seen_at' => now()])->save();

        return response()->json(['ok' => true]);
    }
}
