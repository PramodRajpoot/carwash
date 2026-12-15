<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureOutletManager
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || $user->role !== 'outlet_manager') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Only outlet manager users can perform this action.',
            ], 403);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Your outlet manager account is inactive or suspended.',
            ], 403);
        }

        return $next($request);
    }
}

