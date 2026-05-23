<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UserActivityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SecurityEvent::query()
            ->whereNotNull('username')
            ->selectRaw('
                username,
                COUNT(*) as total_events,
                SUM(CASE WHEN event_type = \'failed_login\' THEN 1 ELSE 0 END) as failed_logins,
                SUM(CASE WHEN event_type = \'successful_login\' THEN 1 ELSE 0 END) as successful_logins,
                MAX(created_at) as last_seen
            ')
            ->groupBy('username');

        if ($request->filled('search')) {
            $query->where('username', 'like', "%{$request->search}%");
        }

        $users = $query->orderByDesc('total_events')->get();

        return response()->json($users);
    }
}
