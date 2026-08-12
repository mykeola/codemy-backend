<?php

namespace App\Modules\Auth\Services;

use App\Models\User; // Assuming standard User model for Students
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Modules\Lecturer\Models\Lecturer; // <--- ADD THIS IMPORT

class AuthService
{
    public function registerStudent(array $data)
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_subscriber' => false, // Default to free tier
        ]);

        // Monthly enrollment quota logic is now handled in EnrollmentService on a per-enrollment basis.

        $token = $user->createToken('student_token')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    public function loginStudent(array $credentials)
    {
        if (!Auth::attempt($credentials)) {
            return null;
        }

        $user = Auth::user();
        $token = $user->createToken('student_token')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    public function registerLecturer(array $data)
    {
        $lecturer = Lecturer::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'bio' => $data['expertise'] ?? null,
            'social_links' => [
                'website' => $data['portfolio'] ?? null
            ],
            'is_verified' => false, // Requires admin approval
        ]);

        return $lecturer;
    }

    // ... existing student methods ...

    public function loginLecturer(array $credentials)
    {
        // // Use the 'lecturer' guard
        // if (!Auth::guard('lecturer')->attempt($credentials)) {
        //     return null;
        // }

        // $lecturer = Auth::guard('lecturer')->user();
        
        // // Create a token specifically for lecturers
        // // You can add abilities like ['course:create'] here later
        // $token = $lecturer->createToken('lecturer_token')->plainTextToken;

        // return ['user' => $lecturer, 'token' => $token];
        // 1. Find the Lecturer manually by Email
        $lecturer = Lecturer::where('email', $credentials['email'])->first();

        // 2. Check if User Exists AND Password Matches
        // We use Hash::check because we don't want to start a Session (Auth::attempt does)
        if (! $lecturer || ! Hash::check($credentials['password'], $lecturer->password)) {
            return null;
        }

        // 3. Generate Token
        // This works because your Lecturer model uses the 'HasApiTokens' trait
        $token = $lecturer->createToken('lecturer_token')->plainTextToken;

        return ['user' => $lecturer, 'token' => $token];
    }

    public function loginAdmin(array $credentials)
    {
        if (!Auth::guard('admin')->attempt($credentials)) {
            return null;
        }

        $admin = Auth::guard('admin')->user();
        $token = $admin->createToken('admin_token')->plainTextToken;

        return ['user' => $admin, 'token' => $token];
    }

}