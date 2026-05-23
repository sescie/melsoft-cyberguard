<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'enterprise_system_id',
        'title',
        'description',
        'severity',
        'alert_type',
        'ip_address',
        'username',
        'source_system',
        'event_ids',
        'metadata',
        'resolved',
        'resolved_at',
        'resolved_by',
    ];

    protected $casts = [
        'event_ids'   => 'array',
        'metadata'    => 'array',
        'resolved'    => 'boolean',
        'resolved_at' => 'datetime',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
    ];

    public function enterpriseSystem(): BelongsTo
    {
        return $this->belongsTo(EnterpriseSystem::class);
    }

    public function scopeActive($query)   { return $query->where('resolved', false); }
    public function scopeResolved($query) { return $query->where('resolved', true); }
}
