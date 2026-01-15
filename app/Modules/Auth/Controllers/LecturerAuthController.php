<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Services\AuthService;
use Illuminate\Http\Request;

class LecturerAuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function login(Request $request)
    {
        
        try {
            // 1. Validation
            $credentials = $request->validate([
                'email' => 'required|email',
                'password' => 'required'
            ]);

            // 2. Attempt Login via Service
            // We wrap this in a try-catch to see if the Service crashes
            $result = $this->authService->loginLecturer($credentials);

            if (!$result) {
                return response()->json(['message' => 'Invalid lecturer credentials'], 401);
            }

            // ✅ FIX: Fetch the actual lecturer object to return to frontend
            $lecturer = \App\Modules\Lecturer\Models\Lecturer::where('email', $request->email)->first();

            // return response()->json([
            //     'token' => $result['token'], // Ensure your service returns this key
            //     'role' => 'lecturer',        // Explicitly send role
            //     'user' => [                  // Send user details for AuthContext
            //         'id' => $lecturer->id,
            //         'name' => $lecturer->name,
            //         'email' => $lecturer->email,
            //         'avatar' => $lecturer->profile_image_url, // If you have this column
            //         'role' => 'lecturer'
            //     ]
            // ]);

            // ✅ STANDARDIZED RESPONSE
            return response()->json([
                'message' => 'Login successful',
                'data' => [
                    'token' => $result['token'],
                    'user' => [
                        'id' => $lecturer->id,
                        'name' => $lecturer->name,
                        'email' => $lecturer->email,
                        'avatar_url' => $lecturer->profile_image_url, // Consistency
                        'role' => 'lecturer' // Explicit role
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            // 🚨 THIS WILL REVEAL THE BUG 🚨
            return response()->json([
                'status' => 'error',
                'message' => 'Server crashed during login',
                'real_error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    
    }

    // ✅ ADD THIS METHOD
    public function logout(Request $request)
    {
        // Revoke the token that was used to authenticate the current request
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }
}