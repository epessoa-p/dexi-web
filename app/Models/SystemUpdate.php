<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Una novedad de Dexi (para toda la plataforma, sin clínica). */
class SystemUpdate extends Model
{
    /** Íconos sugeridos en el formulario del superadmin. */
    public const ICONS = [
        'bi-stars' => 'Novedad',
        'bi-rocket-takeoff' => 'Lanzamiento',
        'bi-magic' => 'Mejora',
        'bi-shield-check' => 'Seguridad',
        'bi-bug' => 'Corrección',
        'bi-book' => 'Ayuda',
        'bi-bell' => 'Avisos',
        'bi-phone' => 'App móvil',
    ];

    protected $fillable = ['slug', 'title', 'body', 'icon', 'module', 'published_at', 'created_by'];

    protected $casts = ['published_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (self $update) {
            $update->slug = $update->slug ?: self::uniqueSlug($update->title);
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title) ?: 'novedad', 100, '');
        $slug = $base;
        for ($i = 2; self::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** Publicadas y para el plan de la clínica (sin clínica, solo las generales; el superadmin, todas). */
    public function scopeVisibleTo(Builder $query, User $user, ?Company $company): Builder
    {
        $query->published();
        if ($user->is_super_admin) {
            return $query;
        }
        $modules = $company?->effectiveFeatures() ?? [];

        return $query->where(fn ($q) => $q->whereNull('module')->orWhereIn('module', $modules));
    }

    /** Desde cuándo cuenta como «sin leer» para esta persona. */
    public static function seenSince(User $user): \Illuminate\Support\Carbon
    {
        return $user->updates_seen_at ?? $user->created_at ?? now();
    }

    public static function unreadCountFor(User $user, ?Company $company): int
    {
        return self::visibleTo($user, $company)->where('published_at', '>', self::seenSince($user))->count();
    }

    public function isUnreadFor(User $user): bool
    {
        return $this->published_at && $this->published_at->gt(self::seenSince($user));
    }

    public function isDraft(): bool
    {
        return $this->published_at === null;
    }
}
