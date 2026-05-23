<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SecurityEventController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SecurityEvent::query()->latest();

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->event_type);
        }

        if ($request->filled('ip_address') || $request->filled('ip')) {
            $ip = $request->ip_address ?? $request->ip;
            $query->where('ip_address', $ip);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('source_system', 'like', "%{$search}%");
            });
        }

        if ($request->filled('suspicious') && $request->suspicious) {
            $query->where('is_suspicious', true);
        }

        $perPage = min((int) ($request->per_page ?? 25), 100);

        return response()->json($query->paginate($perPage));
    }

    public function show(SecurityEvent $securityEvent): JsonResponse
    {
        return response()->json($securityEvent);
    }
}
