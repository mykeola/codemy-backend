<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Requests\StudentRegisterRequest;
use App\Modules\Auth\Requests\StudentLoginRequest;
use App\Modules\Auth\Requests\StudentUpdatePasswordRequest;
use App\Modules\Student\Resources\StudentResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StudentAuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(StudentRegisterRequest $request)
    {
        // Simple validation for now
        $data = $request->validated();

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
                'user' => new StudentResource($result['user'])
            ]
        ], 201);
    }

    public function login(StudentLoginRequest $request)
    {
        $credentials = $request->validated();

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
                'user' => new StudentResource($result['user']) // Ensure User model appends 'role' if needed
            ]
        ]);
    }

    /**
     * Update the logged-in student's password.
     */
    public function updatePassword(StudentUpdatePasswordRequest $request)
    {
        // 1. Validate
        $request->validated();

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
            'user' => new StudentResource($request->user())
        ]);
    }

}