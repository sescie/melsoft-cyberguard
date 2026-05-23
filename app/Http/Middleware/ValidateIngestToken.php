<?php

namespace App\Http\Middleware;

use App\Models\EnterpriseSystem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateIngestToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'error' => 'Missing Authorization header. Include: Authorization: Bearer <your-secret-key>',
            ], 401);
        }

        // Look up the enterprise system by secret key
        $system = EnterpriseSystem::where('secret_key', $token)->first();

        if (!$system) {
            return response()->json([
                'error' => 'Invalid secret key. Register your system in CyberGuard to get a valid key.',
            ], 401);
        }

        if ($system->status === 'suspended') {
            return response()->json([
                'error'   => 'This system has been suspended. Contact your CyberGuard administrator.',
                'system'  => $system->name,
            ], 403);
        }

        if ($system->status === 'inactive') {
            return response()->json([
                'error'  => 'This system is inactive. Activate it in CyberGuard to resume event ingestion.',
                'system' => $system->name,
            ], 403);
        }

        // Optional: enforce IP allowlist
        if (!empty($system->allowed_ips)) {
            $requestIp = $request->ip();
            if (!$system->isIpAllowed($requestIp)) {
                return response()->json([
                    'error'      => "Request IP {$requestIp} is not in this system's allowed IP list.",
                    'system'     => $system->name,
                ], 403);
            }
        }

        // Attach system to request for controllers to use
        $request->merge(['_enterprise_system' => $system]);
        $request->attributes->set('enterprise_system', $system);

        // Update last ping
        $system->update(['last_ping_at' => now()]);

        return $next($request);
    }
}
