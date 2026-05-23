<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EnterpriseSystem;
use App\Models\SecurityEvent;
use App\Models\SecurityAlert;
use App\Models\IpAddress;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class EventIngestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        /** @var EnterpriseSystem $system */
        $system = $request->attributes->get('enterprise_system');

        $validator = Validator::make($request->all(), [
            'event_type'  => 'required|string|in:failed_login,successful_login,unauthorized_access,password_reset,account_lockout,suspicious_activity',
            'ip_address'  => 'required|ip',
            'username'    => 'nullable|string|max:255',
            'location'    => 'nullable|string|max:255',
            'user_agent'  => 'nullable|string|max:500',
            'metadata'    => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        // Track IP record
        $ipRecord = IpAddress::recordEvent($data['ip_address'], $data['event_type']);

        $isSuspicious = in_array($data['event_type'], SecurityEvent::SUSPICIOUS_TYPES)
            || $ipRecord->is_blocked
            || $ipRecord->is_suspicious;

        // Create event tied to this enterprise system
        $event = SecurityEvent::create([
            'enterprise_system_id' => $system->id,
            'event_type'           => $data['event_type'],
            'username'             => $data['username'] ?? null,
            'ip_address'           => $data['ip_address'],
            'source_system'        => $system->name,
            'location'             => $data['location'] ?? null,
            'user_agent'           => $data['user_agent'] ?? null,
            'metadata'             => $data['metadata'] ?? null,
            'is_suspicious'        => $isSuspicious,
        ]);

        // Update system counters
        $system->incrementEventCount();

        // Run detection rules
        $alertCreated = $this->runDetectionRules($event, $ipRecord, $system);

        if ($alertCreated) {
            $system->incrementAlertCount();
        }

        return response()->json([
            'success'        => true,
            'event_id'       => $event->id,
            'system'         => $system->name,
            'is_suspicious'  => $isSuspicious,
            'alert_triggered' => $alertCreated,
        ], 201);
    }

    private function runDetectionRules(SecurityEvent $event, IpAddress $ipRecord, EnterpriseSystem $system): bool
    {
        $alertCreated = false;

        // Rule 1: Brute force
        if ($event->event_type === 'failed_login' && $ipRecord->failed_login_count >= config('cyberguard.rules.brute_force_threshold', 5)) {
            $existing = SecurityAlert::where('ip_address', $event->ip_address)
                ->where('alert_type', 'brute_force')
                ->where('resolved', false)
                ->where('created_at', '>=', now()->subHour())
                ->first();

            if (!$existing) {
                SecurityAlert::create([
                    'enterprise_system_id' => $system->id,
                    'title'       => 'Brute Force Attack Detected',
                    'description' => "IP {$event->ip_address} has {$ipRecord->failed_login_count} failed login attempts on {$system->name}.",
                    'severity'    => $ipRecord->failed_login_count >= 10 ? 'critical' : 'high',
                    'alert_type'  => 'brute_force',
                    'ip_address'  => $event->ip_address,
                    'username'    => $event->username,
                    'source_system' => $system->name,
                ]);
                $alertCreated = true;
            }
        }

        // Rule 2: Account lockout
        if ($event->event_type === 'account_lockout') {
            SecurityAlert::create([
                'enterprise_system_id' => $system->id,
                'title'       => 'Account Locked Out',
                'description' => "User {$event->username} locked out on {$system->name}.",
                'severity'    => 'medium',
                'alert_type'  => 'account_lockout',
                'ip_address'  => $event->ip_address,
                'username'    => $event->username,
                'source_system' => $system->name,
            ]);
            $alertCreated = true;
        }

        // Rule 3: Unauthorized access
        if ($event->event_type === 'unauthorized_access') {
            SecurityAlert::create([
                'enterprise_system_id' => $system->id,
                'title'       => 'Unauthorized Access Attempt',
                'description' => "Unauthorized access attempt from {$event->ip_address} on {$system->name}.",
                'severity'    => 'high',
                'alert_type'  => 'unauthorized_access',
                'ip_address'  => $event->ip_address,
                'username'    => $event->username,
                'source_system' => $system->name,
            ]);
            $alertCreated = true;
        }

        // Rule 4: Blocked IP still active
        if ($ipRecord->is_blocked) {
            $existing = SecurityAlert::where('ip_address', $event->ip_address)
                ->where('alert_type', 'blocked_ip_activity')
                ->where('resolved', false)
                ->where('created_at', '>=', now()->subHours(6))
                ->first();

            if (!$existing) {
                SecurityAlert::create([
                    'enterprise_system_id' => $system->id,
                    'title'       => 'Blocked IP Still Active',
                    'description' => "Blocked IP {$event->ip_address} is still sending events to {$system->name}.",
                    'severity'    => 'critical',
                    'alert_type'  => 'blocked_ip_activity',
                    'ip_address'  => $event->ip_address,
                    'username'    => $event->username,
                    'source_system' => $system->name,
                ]);
                $alertCreated = true;
            }
        }

        return $alertCreated;
    }
}
