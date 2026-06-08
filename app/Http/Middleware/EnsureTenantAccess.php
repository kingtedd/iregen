<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class EnsureTenantAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            if (! $user) {
                return response()->json(['message' => 'User not found.'], 401);
            }

            if (! $user->is_active) {
                return response()->json(['message' => 'Account is disabled.'], 403);
            }

            if (! $user->tenant || ! $user->tenant->is_active) {
                return response()->json(['message' => 'Tenant is inactive or not found.'], 403);
            }

            // Bind tenant context to request
            $request->merge(['_tenant_id' => $user->tenant_id]);
            $request->attributes->set('tenant', $user->tenant);
            $request->attributes->set('auth_user', $user);

        } catch (JWTException $e) {
            return response()->json(['message' => 'Token is invalid or expired.'], 401);
        }

        return $next($request);
    }
}
