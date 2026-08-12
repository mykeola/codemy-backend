<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use App\Modules\Lecturer\Models\Lecturer;
use App\Modules\Admin\Models\Admin;
use App\Modules\Auth\Mail\ResetPasswordLinkMail;
use Illuminate\Support\Facades\Validator;

class ForgotPasswordController extends Controller
{
    /**
     * Send a reset link to the given user.
     */
    public function sendResetLink(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'role' => 'required|in:student,lecturer,admin',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $email = $request->email;
        $role = $request->role;

        // 1. Check if user exists in the specified role table
        $user = $this->getUserByRole($email, $role);

        // We always return the same message to prevent email enumeration
        $genericSuccessMessage = 'If an account with that email and role exists, a password reset link has been sent.';

        if (!$user) {
            return response()->json(['message' => $genericSuccessMessage]);
        }

        // 2. Generate Secure Token
        $token = Str::random(64);
        
        // 3. Store Hashed Token in DB
        // Using role:email as primary key to prevent role spoofing
        $key = "{$role}:{$email}";
        
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $key],
            [
                'token' => hash('sha256', $token),
                'created_at' => now()
            ]
        );

        // 4. Construct URL
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:5173');
        $resetLink = rtrim($frontendUrl, '/') . "/reset-password?token={$token}&email=" . urlencode($email) . "&role={$role}";

        // 5. Send Email
        Mail::to($email)->send(new ResetPasswordLinkMail($resetLink, $user->name));

        return response()->json([
            'message' => $genericSuccessMessage
        ]);
    }

    /**
     * Reset the user's password.
     */
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'role' => 'required|in:student,lecturer,admin',
            'token' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $email = $request->email;
        $role = $request->role;
        $token = $request->token;

        $key = "{$role}:{$email}";

        // 1. Retrieve the token record
        $record = DB::table('password_reset_tokens')->where('email', $key)->first();

        if (!$record) {
            return response()->json(['message' => 'Invalid or expired password reset token.'], 400);
        }

        // 2. Check Expiration (10 minutes)
        $createdAt = \Carbon\Carbon::parse($record->created_at);
        if (now()->diffInMinutes($createdAt) > 10) {
            DB::table('password_reset_tokens')->where('email', $key)->delete();
            return response()->json(['message' => 'This password reset link has expired.'], 400);
        }

        // 3. Verify Token using hash_equals
        if (!hash_equals($record->token, hash('sha256', $token))) {
            return response()->json(['message' => 'Invalid password reset token.'], 400);
        }

        // 4. Find the user
        $user = $this->getUserByRole($email, $role);

        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        // 5. Update Password
        $user->password = Hash::make($request->password);
        $user->save();

        // 6. Delete Token
        DB::table('password_reset_tokens')->where('email', $key)->delete();

        return response()->json([
            'message' => 'Your password has been successfully reset.'
        ]);
    }

    /**
     * Helper to get user by role.
     */
    private function getUserByRole(string $email, string $role)
    {
        return match ($role) {
            'student' => User::where('email', $email)->first(),
            'lecturer' => Lecturer::where('email', $email)->first(),
            'admin' => Admin::where('email', $email)->first(),
            default => null,
        };
    }
}
