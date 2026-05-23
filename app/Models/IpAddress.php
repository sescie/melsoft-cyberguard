<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IpAddress extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip_address',
        'is_blocked',
        'is_suspicious',
        'blocked_reason',
        'blocked_at',
        'event_count',
        'failed_login_count',
        'last_seen_at',
        'metadata',
    ];

    protected $casts = [
        'is_blocked'    => 'boolean',
        'is_suspicious' => 'boolean',
        'blocked_at'    => 'datetime',
        'last_seen_at'  => 'datetime',
        'metadata'      => 'array',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];

    public static function recordEvent(string $ip, string $eventType): static
    {
        $record = static::firstOrCreate(['ip_address' => $ip]);

        $record->increment('event_count');
        $record->last_seen_at = now();

        if ($eventType === 'failed_login') {
            $record->increment('failed_login_count');
        }

        // Mark suspicious if too many failed logins
        if ($record->failed_login_count >= 5) {
            $record->is_suspicious = true;
        }

        $record->save();

        return $record;
    }

    public function block(string $reason = 'Manually blocked'): void
    {
        $this->is_blocked    = true;
        $this->blocked_reason = $reason;
        $this->blocked_at    = now();
        $this->save();
    }

    public function unblock(): void
    {
        $this->is_blocked     = false;
        $this->blocked_reason = null;
        $this->blocked_at     = null;
        $this->save();
    }
}
