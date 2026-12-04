<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->user() || $request->user()->role !== 'super_admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Only super admin users can perform this action.',
            ], 403);
        }

        return $next($request);
    }
}
