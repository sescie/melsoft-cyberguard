<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SecurityAlert;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SecurityAlertController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SecurityAlert::query()->latest();

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->has('resolved')) {
            $resolved = filter_var($request->resolved, FILTER_VALIDATE_BOOLEAN);
            $query->where('resolved', $resolved);
        }

        $perPage = min((int) ($request->per_page ?? 20), 100);

        return response()->json($query->paginate($perPage));
    }

    public function show(SecurityAlert $securityAlert): JsonResponse
    {
        return response()->json($securityAlert);
    }

    public function resolve(SecurityAlert $securityAlert, Request $request): JsonResponse
    {
        $securityAlert->update([
            'resolved'    => true,
            'resolved_at' => now(),
            'resolved_by' => $request->user()?->name ?? 'system',
        ]);

        return response()->json(['success' => true, 'alert' => $securityAlert]);
    }

    public function resolveAll(Request $request): JsonResponse
    {
        $count = SecurityAlert::where('resolved', false)->update([
            'resolved'    => true,
            'resolved_at' => now(),
            'resolved_by' => $request->user()?->name ?? 'system',
        ]);

        return response()->json(['success' => true, 'resolved_count' => $count]);
    }
}
