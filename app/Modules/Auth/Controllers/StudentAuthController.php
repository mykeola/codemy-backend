<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash; // <--- IMPORTANT: Add this import

class StudentAuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(Request $request)
    {
        // Simple validation for now
        $data = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8'
        ]);

        $result = $this->authService->registerStudent($data);

        // return response()->json([
        //     'message' => 'Registration successful',
        //     'token' => $result['token'],
        //     'user' => $result['user']
        // ], 201);

        // ✅ STANDARDIZED RESPONSE
        return response()->json([
            'message' => 'Registration successful',
            'data' => [
                'token' => $result['token'],
                'user' => $result['user']
            ]
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $result = $this->authService->loginStudent($credentials);

        if (!$result) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        // return response()->json([
        //     'token' => $result['token'],
        //     'user' => $result['user']
        // ]);

        return response()->json([
            'message' => 'Login successful',
            'data' => [
                'token' => $result['token'],
                'user' => $result['user'] // Ensure User model appends 'role' if needed
            ]
        ]);
    }

    /**
     * Update the logged-in student's password.
     */
    public function updatePassword(Request $request)
    {
        // 1. Validate
        $request->validate([
            'current_password' => ['required', 'current_password'], // Checks if old password matches DB
            'password' => ['required', 'string', 'min:8', 'confirmed'], // Checks if new password matches confirmation
        ]);

        // 2. Update
        $user = $request->user();
        
        $user->update([
            'password' => Hash::make($request->password)
        ]);

        return response()->json([
            'message' => 'Password updated successfully.'
        ]);
    }

    /**
     * Get the authenticated user's profile.
     * This syncs the frontend with the latest database status (like is_subscriber).
     */
    public function me(Request $request)
    {
        return response()->json([
            'user' => $request->user()
        ]);
    }

}