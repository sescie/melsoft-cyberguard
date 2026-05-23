<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'enterprise_system_id',
        'event_type',
        'username',
        'ip_address',
        'source_system',
        'location',
        'user_agent',
        'metadata',
        'is_suspicious',
    ];

    protected $casts = [
        'metadata'      => 'array',
        'is_suspicious' => 'boolean',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];

    const SUSPICIOUS_TYPES = [
        'failed_login',
        'unauthorized_access',
        'account_lockout',
        'suspicious_activity',
    ];

    public function enterpriseSystem(): BelongsTo
    {
        return $this->belongsTo(EnterpriseSystem::class);
    }

    public function scopeSuspicious($query)     { return $query->where('is_suspicious', true); }
    public function scopeByIp($query, string $ip) { return $query->where('ip_address', $ip); }
    public function scopeRecent($query, int $hours = 24) { return $query->where('created_at', '>=', now()->subHours($hours)); }
}
