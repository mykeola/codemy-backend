<?php

namespace App\Modules\Lecturer\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LecturerProfileController extends Controller
{
    /**
     * Get the authenticated lecturer's profile
     */
    public function index(Request $request)
    {
        return response()->json($request->user());
    }

    /**
     * Update the profile
     */
    public function update(Request $request)
    {
        $lecturer = $request->user();
        $input = $request->all();

        // ✅ FIX: Manually decode JSON strings back into Arrays
        // This is necessary because FormData sends complex data as strings
        foreach (['social_links', 'publications', 'certifications'] as $field) {
            if ($request->has($field) && is_string($request->input($field))) {
                $decoded = json_decode($request->input($field), true);
                if (is_array($decoded)) {
                    $input[$field] = $decoded;
                }
            }
        }

        // Merge the decoded arrays back into the request so validation sees them as arrays
        $request->replace($input);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'bio' => 'nullable|string|max:2000',
            'phone' => 'nullable|string|max:20',
            'avatar' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif|max:5120', // Increased to 5MB
            // Validate Arrays
            'social_links' => 'nullable|array',
            'publications' => 'nullable|array',
            'certifications' => 'nullable|array', // Max 2MB image
        ]);

        // Handle Avatar Upload
        if ($request->hasFile('avatar')) {
            // Optional: Delete old avatar if it exists
            // if ($lecturer->avatar) Storage::disk('public')->delete($lecturer->avatar);

            $path = $request->file('avatar')->store('avatars', 'public');
            $validated['avatar'] = asset('storage/' . $path);
        }

        $lecturer->update($validated);

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $lecturer
        ]);
    }
}