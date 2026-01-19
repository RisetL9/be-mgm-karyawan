<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!auth()->check()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Please login first.'
                ], 401);
            }
            return redirect('/login');
        }

        $user = auth()->user();
        
        if (!$user->hasRole($role)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. You do not have the required role.',
                    'required_role' => $role,
                    'user_role' => $user->role
                ], 403);
            }
            abort(403, 'Unauthorized action.');
        }

        return $next($request);
    }
}