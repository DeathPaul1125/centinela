<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    public const STATUSES = ['active', 'suspended', 'revoked'];

    protected $fillable = [
        'customer_id', 'license_key', 'product', 'plan', 'max_agents', 'features',
        'expires_at', 'lease_days', 'max_activations', 'status', 'notes',
    ];

    protected $appends = ['code', 'effective_status'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'expires_at' => 'datetime',
            'max_agents' => 'integer',
            'lease_days' => 'integer',
            'max_activations' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function activations(): HasMany
    {
        return $this->hasMany(Activation::class);
    }

    /** Activaciones que ocupan lugar (no liberadas). */
    public function activeActivations(): HasMany
    {
        return $this->activations()->whereNull('released_at');
    }

    public function events(): HasMany
    {
        return $this->hasMany(LicenseEvent::class);
    }

    /** Identificador que viaja dentro de la licencia, p. ej. L-000042. */
    public function getCodeAttribute(): string
    {
        return 'L-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Estado tal como lo ve el cliente: active | expired | suspended | revoked. */
    public function getEffectiveStatusAttribute(): string
    {
        if ($this->status === 'active' && $this->isExpired()) {
            return 'expired';
        }

        return (string) $this->status;
    }

    /** Clave nueva con formato CENT-XXXXX-XXXXX-XXXXX-XXXXX (sin caracteres ambiguos). */
    public static function generateKey(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $groups = [];
            for ($g = 0; $g < 4; $g++) {
                $group = '';
                for ($i = 0; $i < 5; $i++) {
                    $group .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                }
                $groups[] = $group;
            }
            $key = 'CENT-'.implode('-', $groups);
        } while (static::where('license_key', $key)->exists());

        return $key;
    }

    /**
     * Datos que se firman dentro de la licencia.
     *
     * @param  string|null  $fingerprint  equipo al que queda atada (null = cualquiera)
     * @param  bool  $online  true = con plazo de revalidacion; false = licencia sin conexion
     */
    public function claims(?string $fingerprint, bool $online): array
    {
        $now = now()->timestamp;

        return [
            'license_id' => $this->code,
            'customer' => $this->customer->name,
            'product' => $this->product,
            'plan' => $this->plan,
            'max_agents' => $this->max_agents,
            'features' => array_values($this->features ?? []),
            'issued_at' => $now,
            'expires_at' => $this->expires_at?->timestamp,
            'fingerprint' => $fingerprint,
            'lease_until' => $online ? $now + max(1, $this->lease_days) * 86400 : null,
        ];
    }

    public function log(string $type, string $message, array $extra = []): void
    {
        $this->events()->create(array_merge([
            'type' => $type,
            'message' => mb_substr($message, 0, 500),
            'created_at' => now(),
        ], $extra));
    }
}
