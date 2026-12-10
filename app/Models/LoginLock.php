<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Contador de intentos fallidos y bloqueo de una cuenta (por correo) o de una
 * conexión (por IP). Lo maneja App\Support\LoginGuard.
 */
class LoginLock extends Model
{
    public const ACCOUNT = 'account';

    public const IP = 'ip';

    protected $fillable = ['type', 'key', 'failures', 'lockouts', 'locked_until', 'last_failed_at', 'last_ip'];

    protected function casts(): array
    {
        return [
            'locked_until' => 'datetime',
            'last_failed_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('locked_until', '>', now());
    }

    public function isLocked(): bool
    {
        return $this->locked_until?->isFuture() ?? false;
    }
}
