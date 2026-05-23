<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use App\Models\SecurityAlert;
use App\Models\IpAddress;
use App\Models\EnterpriseSystem;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'total_events'      => SecurityEvent::count(),
            'active_alerts'     => SecurityAlert::where('resolved', false)->count(),
            'blocked_ips'       => IpAddress::where('is_blocked', true)->count(),
            'suspicious_ips'    => IpAddress::where('is_suspicious', true)->where('is_blocked', false)->count(),
            'critical_alerts'   => SecurityAlert::where('resolved', false)->where('severity', 'critical')->count(),
            'events_last_hour'  => SecurityEvent::where('created_at', '>=', now()->subHour())->count(),
            'events_last_24h'   => SecurityEvent::where('created_at', '>=', now()->subDay())->count(),
            'monitored_users'   => SecurityEvent::whereNotNull('username')->distinct('username')->count('username'),
            'failed_logins_24h' => SecurityEvent::where('event_type', 'failed_login')->where('created_at', '>=', now()->subDay())->count(),
            'active_systems'    => EnterpriseSystem::where('status', 'active')->count(),
            'total_systems'     => EnterpriseSystem::count(),
        ]);
    }
}
