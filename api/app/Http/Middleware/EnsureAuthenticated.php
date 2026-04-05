<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticated
{
    /**
     * Handle an incoming request.
     * Checks authentication via Sanctum (supports both session and token)
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if user is authenticated via Sanctum
        // This works for both web (session) and mobile (Bearer token) authentication
        if (!$request->user()) {
            return response()->json([
                'success' => false,
                'authenticated' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        return $next($request);
    }
}

