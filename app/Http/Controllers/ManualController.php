<?php

namespace App\Http\Controllers;

use App\Support\Manual;

/**
 * Manual de usuario: los temas de las pantallas que el usuario tiene en su
 * menú. Un administrador ve todo; un cajero, solo lo de su cargo.
 */
class ManualController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $sections = Manual::forUser($user, $user->getCurrentCompany());
        $total = collect($sections)->sum(fn ($s) => count($s['topics']));
        $all = Manual::clinicTotal();

        return view('manual.index', compact('sections', 'total', 'all'));
    }
}
