<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        foreach ($permissions as $permission) {
            if (!$request->user() || !$request->user()->hasPermissionTo($permission)) {
                return response()->json(['message' => 'Permission non accordée.'], 403);
            }
        }

        return $next($request);
    }
}
