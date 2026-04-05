<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    /**
     * Handle an incoming request.
     * Force HTTPS in production environment only.
     * For API routes, returns JSON error instead of redirect.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only enforce HTTPS in production
        if (app()->environment('production') && !$request->secure()) {
            // For API routes, return JSON error instead of redirect
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'HTTPS is required for this request',
                    'error' => 'The request must be made over HTTPS',
                ], 400);
            }

            // For web routes, redirect to HTTPS
            return redirect()->secure($request->getRequestUri());
        }

        return $next($request);
    }
}

