<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Requests\LecturerLoginRequest;
use App\Modules\Lecturer\Resources\LecturerResource;
use Illuminate\Http\Request;

class LecturerAuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:lecturers,email',
            'password' => 'required|string|min:8',
            'portfolio' => 'nullable|string',
            'expertise' => 'nullable|string',
        ]);

        try {
            $lecturer = $this->authService->registerLecturer($validated);
            return response()->json([
                'message' => 'Application submitted successfully. Please wait for admin approval.',
                'data' => $lecturer
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while submitting your application.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function login(LecturerLoginRequest $request)
    {
        
        try {
            // 1. Validation (Handled by LecturerLoginRequest)
            $credentials = $request->validated();

            // 2. Attempt Login via Service
            // We wrap this in a try-catch to see if the Service crashes
            $result = $this->authService->loginLecturer($credentials);

            if (!$result) {
                return response()->json(['message' => 'Invalid lecturer credentials'], 401);
            }

            // ✅ FIX: Use the lecturer object returned by the service
            $lecturer = $result['user'];

            // ✅ STANDARDIZED RESPONSE with API Resource
            return response()->json([
                'message' => 'Login successful',
                'data' => [
                    'token' => $result['token'],
                    'user' => new LecturerResource($lecturer)
                ]
            ]);

        } catch (\Exception $e) {
            // 🚨 SENSITIVE DATA REMOVED 🚨
            return response()->json([
                'status' => 'error',
                'message' => 'An unexpected error occurred during login. Please try again later.'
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