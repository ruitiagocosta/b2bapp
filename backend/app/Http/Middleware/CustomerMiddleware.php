<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CustomerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('sanctum')->user();

        if (!$user || !$user->isCustomer()) {
            return response()->json([
                'error' => ['code' => 'FORBIDDEN', 'message' => 'Customer access required.'],
                'meta'  => ['timestamp' => now()->toIso8601String()],
            ], 403);
        }

        return $next($request);
    }
}
