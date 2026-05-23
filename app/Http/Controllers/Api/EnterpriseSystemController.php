<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EnterpriseSystem;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class EnterpriseSystemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = EnterpriseSystem::withCount(['securityEvents', 'securityAlerts'])
            ->orderByDesc('last_ping_at');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('slug', 'like', "%{$request->search}%")
                  ->orWhere('contact_email', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json($query->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|max:100',
            'description'   => 'nullable|string|max:500',
            'contact_email' => 'nullable|email|max:255',
            'environment'   => 'nullable|in:production,staging,development',
            'allowed_ips'   => 'nullable|array',
            'allowed_ips.*' => 'ip',
            'metadata'      => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        $system = EnterpriseSystem::create([
            'name'          => $data['name'],
            'slug'          => Str::slug($data['name']) . '-' . Str::random(4),
            'description'   => $data['description'] ?? null,
            'contact_email' => $data['contact_email'] ?? null,
            'environment'   => $data['environment'] ?? 'production',
            'allowed_ips'   => $data['allowed_ips'] ?? null,
            'metadata'      => $data['metadata'] ?? null,
            'secret_key'    => EnterpriseSystem::generateSecretKey(),
            'status'        => 'active',
        ]);

        // Return the secret key once — it won't be shown again in listings
        return response()->json([
            'system'     => $system,
            'secret_key' => $system->secret_key, // shown once on creation
            'message'    => 'System registered. Copy the secret key — it will not be shown again.',
        ], 201);
    }

    public function show(EnterpriseSystem $enterpriseSystem): JsonResponse
    {
        $enterpriseSystem->loadCount(['securityEvents', 'securityAlerts']);
        $enterpriseSystem->load([
            'securityEvents' => fn($q) => $q->latest()->limit(5),
            'securityAlerts' => fn($q) => $q->where('resolved', false)->latest()->limit(5),
        ]);

        return response()->json($enterpriseSystem);
    }

    public function update(Request $request, EnterpriseSystem $enterpriseSystem): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'          => 'sometimes|string|max:100',
            'description'   => 'nullable|string|max:500',
            'contact_email' => 'nullable|email|max:255',
            'environment'   => 'nullable|in:production,staging,development',
            'status'        => 'nullable|in:active,inactive,suspended',
            'allowed_ips'   => 'nullable|array',
            'allowed_ips.*' => 'ip',
            'metadata'      => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $enterpriseSystem->update($validator->validated());

        return response()->json(['system' => $enterpriseSystem, 'message' => 'System updated.']);
    }

    public function destroy(EnterpriseSystem $enterpriseSystem): JsonResponse
    {
        $enterpriseSystem->delete();
        return response()->json(['message' => 'System removed.']);
    }

    public function rotateKey(EnterpriseSystem $enterpriseSystem): JsonResponse
    {
        $newKey = $enterpriseSystem->rotateKey();

        return response()->json([
            'secret_key' => $newKey,
            'message'    => 'Secret key rotated. Update your enterprise system immediately.',
        ]);
    }

    public function suspend(EnterpriseSystem $enterpriseSystem): JsonResponse
    {
        $enterpriseSystem->update(['status' => 'suspended']);
        return response()->json(['message' => "System '{$enterpriseSystem->name}' suspended."]);
    }

    public function activate(EnterpriseSystem $enterpriseSystem): JsonResponse
    {
        $enterpriseSystem->update(['status' => 'active']);
        return response()->json(['message' => "System '{$enterpriseSystem->name}' activated."]);
    }

    public function stats(EnterpriseSystem $enterpriseSystem): JsonResponse
    {
        $stats = [
            'total_events'      => $enterpriseSystem->securityEvents()->count(),
            'active_alerts'     => $enterpriseSystem->securityAlerts()->where('resolved', false)->count(),
            'failed_logins_24h' => $enterpriseSystem->securityEvents()
                ->where('event_type', 'failed_login')
                ->where('created_at', '>=', now()->subDay())
                ->count(),
            'events_by_type'    => $enterpriseSystem->securityEvents()
                ->selectRaw('event_type, COUNT(*) as count')
                ->groupBy('event_type')
                ->pluck('count', 'event_type'),
            'events_last_24h'   => $enterpriseSystem->securityEvents()
                ->where('created_at', '>=', now()->subDay())
                ->count(),
        ];

        return response()->json($stats);
    }
}
