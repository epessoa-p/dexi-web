<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginLock;
use App\Support\LoginGuard;

/**
 * Bloqueos del inicio de sesión de toda la plataforma (solo el operador):
 * cuentas y conexiones bloqueadas ahora, e intentos fallidos recientes.
 */
class LoginLockController extends Controller
{
    public function index()
    {
        return view('admin.login-locks.index', [
            'active' => LoginLock::active()->orderBy('locked_until', 'desc')->get(),
            'recent' => LoginLock::where(fn ($q) => $q->whereNull('locked_until')->orWhere('locked_until', '<=', now()))
                ->where('last_failed_at', '>=', now()->subDay())
                ->orderByDesc('last_failed_at')->limit(50)->get(),
        ]);
    }

    public function destroy(LoginLock $lock)
    {
        LoginGuard::unlock($lock->type, $lock->key);

        $what = $lock->type === LoginLock::IP ? "la conexión {$lock->key}" : "la cuenta {$lock->key}";

        return back()->with('success', "Se desbloqueó {$what}.");
    }
}
