<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Modules\Admin\Models\Admin;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        // 1. Check the ADMIN table (not Users, not Lecturers)
        $admin = Admin::where('email', $request->email)->first();

        // 2. Validate Password
        if (! $admin || ! Hash::check($request->password, $admin->password)) {
            return response()->json(['message' => 'Invalid admin credentials'], 401);
        }

        // 3. Issue Token
        $token = $admin->createToken('admin-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'role' => $admin->role,
                    'profile_image_url' => null,
                    'avatar' => null // Admin might not have an avatar, send null
                ]
            ]
        ]);
    }

    /**
     * ✅ NEW: Logout Function
     * Revokes the token that was used to authenticate the current request.
     */
    public function logout(Request $request)
    {
        // Delete the token currently being used
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    
}