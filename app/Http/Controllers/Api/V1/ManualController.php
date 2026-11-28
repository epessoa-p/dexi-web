<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Manual;
use App\Support\Tenancy;

/**
 * Manual de usuario para la app: los mismos temas que la web, filtrados por el
 * menú del usuario (permisos del cargo + módulos del plan).
 */
class ManualController extends Controller
{
    public function __invoke(Tenancy $tenancy)
    {
        $sections = Manual::forUser(auth()->user(), $tenancy->company());
        $total = collect($sections)->sum(fn ($s) => count($s['topics']));

        return response()->json([
            'partial' => $total < Manual::clinicTotal(),
            'sections' => collect($sections)->map(fn ($s) => [
                'key' => $s['key'],
                'label' => $s['label'],
                'color' => $s['color'],
                'topics' => collect($s['topics'])->map(fn ($t) => [
                    'key' => $t['anchor'],
                    'title' => $t['title'],
                    'menu' => $t['menu'],
                    'summary' => $t['summary'],
                    'steps' => $t['steps'],
                    'tips' => $t['tips'],
                ])->values(),
            ])->values(),
        ]);
    }
}
