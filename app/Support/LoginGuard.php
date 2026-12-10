<?php

namespace App\Support;

use App\Models\LoginLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Protección del inicio de sesión contra adivinar contraseñas.
 *
 * - Cuenta: tras N fallos con el mismo correo, ese correo queda bloqueado un
 *   rato, exista o no el usuario (así no se puede averiguar qué correos existen).
 * - Conexión: tras M fallos desde la misma IP (con cualquier correo), esa IP
 *   no puede intentar entrar con ninguna cuenta.
 * - Cada bloqueo repetido en 24 h dura el doble (15, 30, 60 min…), con tope.
 *
 * Mientras hay bloqueo, el intento se rechaza SIN revisar la contraseña: ni
 * acertando se entra, que es lo que vuelve inútil seguir probando.
 * Solo afecta a iniciar sesión; quien ya está dentro sigue trabajando.
 */
final class LoginGuard
{
    /**
     * Bloqueo vigente que impide entrar con este correo desde esta IP.
     * El de la IP manda (vale para cualquier correo); si no, el de la cuenta.
     *
     * @return array{reason: string, seconds: int, email: ?string}|null
     */
    public static function lockFor(?string $email, string $ip): ?array
    {
        $ipLock = LoginLock::active()->where('type', LoginLock::IP)->where('key', $ip)->first();
        if ($ipLock) {
            return self::describe($ipLock, null);
        }

        $email = self::normalize($email);
        if ($email === '') {
            return null;
        }

        $account = LoginLock::active()->where('type', LoginLock::ACCOUNT)->where('key', $email)->first();

        return $account ? self::describe($account, $email) : null;
    }

    /**
     * Registra un intento fallido en la cuenta y en la IP.
     *
     * @return array{lock: ?array, attempts_left: int, ip_locked: bool}
     */
    public static function failed(?string $email, string $ip): array
    {
        $email = self::normalize($email);
        $account = $email !== '' ? self::hit(LoginLock::ACCOUNT, $email, $ip) : null;
        $conn = self::hit(LoginLock::IP, $ip, $ip);

        $max = (int) config('dexi.login.account.max_attempts');

        return [
            'lock' => self::lockFor($email, $ip),
            'attempts_left' => $account && ! $account->isLocked() ? max(0, $max - $account->failures) : 0,
            'ip_locked' => $conn->isLocked(),
        ];
    }

    /** Entró bien: la cuenta vuelve a empezar de cero. La IP no (otro podría usarla para limpiar su rastro). */
    public static function succeeded(?string $email): void
    {
        LoginLock::where('type', LoginLock::ACCOUNT)->where('key', self::normalize($email))->delete();
    }

    /** Quita el bloqueo (lo hace un administrador). */
    public static function unlock(string $type, string $key): void
    {
        LoginLock::where('type', $type)->where('key', $type === LoginLock::ACCOUNT ? self::normalize($key) : $key)->delete();
    }

    public static function accountLock(?string $email): ?LoginLock
    {
        return LoginLock::active()->where('type', LoginLock::ACCOUNT)->where('key', self::normalize($email))->first();
    }

    /** Mensaje para mostrar a quien intenta entrar. */
    public static function message(array $lock): string
    {
        $wait = self::wait($lock['seconds']);

        return $lock['reason'] === LoginLock::IP
            ? "Hubo demasiados intentos fallidos desde esta conexión. Por seguridad, espera {$wait} para volver a intentar."
            : "Por seguridad, esta cuenta quedó bloqueada por demasiados intentos fallidos. Intenta de nuevo en {$wait} o pide al administrador que la desbloquee.";
    }

    /** «14 min», «1 h 30 min», «40 s». */
    public static function wait(int $seconds): string
    {
        if ($seconds < 60) {
            return "{$seconds} s";
        }
        $minutes = (int) ceil($seconds / 60);
        if ($minutes < 60) {
            return "{$minutes} min";
        }

        return intdiv($minutes, 60).' h'.($minutes % 60 ? ' '.($minutes % 60).' min' : '');
    }

    public static function normalize(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }

    private static function hit(string $type, string $key, string $ip): LoginLock
    {
        $rules = config("dexi.login.{$type}");
        $window = (int) config('dexi.login.window_minutes');

        return DB::transaction(function () use ($type, $key, $ip, $rules, $window) {
            $row = LoginLock::where('type', $type)->where('key', $key)->lockForUpdate()->first()
                ?? new LoginLock(['type' => $type, 'key' => $key, 'failures' => 0, 'lockouts' => 0]);

            // Fallos viejos no suman; un día tranquilo borra la escalada.
            if ($row->last_failed_at && $row->last_failed_at->lt(now()->subMinutes($window))) {
                $row->failures = 0;
            }
            if ($row->last_failed_at && $row->last_failed_at->lt(now()->subDay())) {
                $row->lockouts = 0;
            }

            $row->failures++;
            $row->last_failed_at = now();
            $row->last_ip = $ip;

            if ($row->failures >= $rules['max_attempts']) {
                $row->lockouts++;
                $minutes = min($rules['lock_minutes'] * 2 ** ($row->lockouts - 1), (int) config('dexi.login.max_lock_minutes'));
                $row->locked_until = now()->addMinutes($minutes);
                $row->failures = 0;

                Log::warning('Inicio de sesión bloqueado por intentos fallidos', [
                    'type' => $type, 'key' => $key, 'ip' => $ip, 'minutes' => $minutes, 'lockouts' => $row->lockouts,
                ]);
            }

            $row->save();

            return $row;
        });
    }

    private static function describe(LoginLock $lock, ?string $email): array
    {
        return [
            'reason' => $lock->type,
            'seconds' => max(1, (int) ceil(now()->diffInSeconds($lock->locked_until, true))),
            'email' => $email,
        ];
    }
}
