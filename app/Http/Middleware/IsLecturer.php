<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Modules\Lecturer\Models\Lecturer; // Import your Lecturer Model

class IsLecturer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // 1. Must be a Lecturer Model
        if (! $user instanceof \App\Modules\Lecturer\Models\Lecturer) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        // 2. NEW: Must be Verified by Admin
        if (! $user->is_verified) {
            return response()->json([
                'message' => 'Your account is pending verification. Please wait for Admin approval.'
            ], 403);
        }

        return $next($request);
    }
}