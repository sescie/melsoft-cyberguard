<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class EnterpriseSystem extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'contact_email',
        'secret_key',
        'status',           // active | inactive | suspended
        'environment',      // production | staging | development
        'allowed_ips',      // JSON array of allowed IPs (empty = any)
        'event_count',
        'alert_count',
        'last_ping_at',
        'metadata',
    ];

    protected $casts = [
        'allowed_ips'  => 'array',
        'metadata'     => 'array',
        'last_ping_at' => 'datetime',
        'created_at'   => 'datetime',
        'updated_at'   => 'datetime',
    ];

    protected $hidden = ['secret_key'];

    // ── Relationships ─────────────────────────────────────────

    public function securityEvents(): HasMany
    {
        return $this->hasMany(SecurityEvent::class);
    }

    public function securityAlerts(): HasMany
    {
        return $this->hasMany(SecurityAlert::class);
    }

    // ── Scopes ───────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // ── Helpers ──────────────────────────────────────────────

    public static function generateSecretKey(): string
    {
        return 'cgk_' . Str::random(12) . '_' . Str::random(20);
    }

    public function rotateKey(): string
    {
        $newKey = static::generateSecretKey();
        $this->update(['secret_key' => $newKey]);
        return $newKey;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function recordPing(): void
    {
        $this->update(['last_ping_at' => now()]);
    }

    public function incrementEventCount(): void
    {
        $this->increment('event_count');
    }

    public function incrementAlertCount(): void
    {
        $this->increment('alert_count');
    }

    public function isIpAllowed(string $ip): bool
    {
        if (empty($this->allowed_ips)) {
            return true; // No restriction
        }
        return in_array($ip, $this->allowed_ips);
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'active'    => 'green',
            'inactive'  => 'gray',
            'suspended' => 'red',
            default     => 'gray',
        };
    }
}
