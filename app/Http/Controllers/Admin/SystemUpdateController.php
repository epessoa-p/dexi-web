<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\SystemUpdate;
use Illuminate\Http\Request;

/**
 * «Novedades de Dexi» (solo superadmin): lo que aparece en la campana de todas
 * las clínicas. También llegan por script SQL (database/sql/novedades).
 */
class SystemUpdateController extends Controller
{
    public function index()
    {
        return view('admin.system-updates.index', [
            'updates' => SystemUpdate::with('author')->orderByRaw('published_at is null desc')->latest('published_at')->latest('id')->paginate(20),
            'modules' => self::modules(),
            'icons' => SystemUpdate::ICONS,
        ]);
    }

    public function store(Request $request)
    {
        SystemUpdate::create($this->validated($request) + ['created_by' => auth()->id()]);

        return back()->with('success', $request->boolean('publish') ? 'Novedad publicada: ya aparece en la campana.' : 'Novedad guardada como borrador.');
    }

    public function update(Request $request, SystemUpdate $update)
    {
        $data = $this->validated($request);
        // Si ya estaba publicada, conserva su fecha (no vuelve a salir como nueva).
        if ($update->published_at && $request->boolean('publish')) {
            unset($data['published_at']);
        }
        $update->update($data);

        return back()->with('success', 'Novedad actualizada.');
    }

    public function destroy(SystemUpdate $update)
    {
        $update->delete();

        return back()->with('success', 'Novedad eliminada.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['nullable', 'string', 'max:2000'],
            'icon' => ['required', 'in:'.implode(',', array_keys(SystemUpdate::ICONS))],
            'module' => ['nullable', 'in:'.implode(',', array_keys(self::modules()))],
        ]);
        $data['published_at'] = $request->boolean('publish') ? now() : null;

        return $data;
    }

    /** @return array<string, string> módulo => nombre */
    public static function modules(): array
    {
        return Plan::MODULES;
    }
}
