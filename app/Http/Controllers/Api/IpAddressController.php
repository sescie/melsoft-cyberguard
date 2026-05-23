<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IpAddress;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class IpAddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = IpAddress::query()->orderByDesc('event_count');

        if ($request->filled('search')) {
            $query->where('ip_address', 'like', "%{$request->search}%");
        }

        if ($request->filled('status')) {
            match ($request->status) {
                'blocked'    => $query->where('is_blocked', true),
                'suspicious' => $query->where('is_suspicious', true)->where('is_blocked', false),
                default      => null,
            };
        }

        $perPage = min((int) ($request->per_page ?? 20), 100);

        return response()->json($query->paginate($perPage));
    }

    public function block(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'ip_address' => 'required|ip',
            'reason'     => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $ip = IpAddress::firstOrCreate(['ip_address' => $request->ip_address]);
        $ip->block($request->reason ?? 'Manually blocked by administrator');

        return response()->json(['success' => true, 'ip' => $ip]);
    }

    public function unblock(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'ip_address' => 'required|ip',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $ip = IpAddress::where('ip_address', $request->ip_address)->firstOrFail();
        $ip->unblock();

        return response()->json(['success' => true, 'ip' => $ip]);
    }
}
