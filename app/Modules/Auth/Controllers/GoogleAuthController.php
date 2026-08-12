<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Student\Resources\StudentResource;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function login(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        $idToken = $request->token;
        $clientId = config('services.google.client_id');

        if (!$clientId) {
            return response()->json(['message' => 'Google Client ID not configured.'], 500);
        }

        try {
            // ✅ LIGHTWEIGHT VERIFICATION (No heavy library needed)
            $response = \Illuminate\Support\Facades\Http::get("https://oauth2.googleapis.com/tokeninfo", [
                'id_token' => $idToken
            ]);

            if ($response->failed()) {
                return response()->json(['message' => 'Invalid Google token'], 401);
            }

            $payload = $response->json();

            // Security: Verify that the audience matches our Client ID
            if (isset($payload['aud']) && $payload['aud'] === $clientId) {
                $email = $payload['email'];
                $name = $payload['name'];
                $avatar = $payload['picture'] ?? null;

                // Find or Create User
                $user = User::where('email', $email)->first();

                if (!$user) {
                    $user = User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => bcrypt(Str::random(16)),
                        'role' => 'student', // Everyone via Google is a student
                        'avatar' => $avatar,
                        'is_subscriber' => false,
                    ]);
                }

                $token = $user->createToken('google-auth-token')->plainTextToken;

                return response()->json([
                    'message' => 'Login successful',
                    'data' => [
                        'token' => $token,
                        'user' => new StudentResource($user)
                    ]
                ]);
            } else {
                return response()->json(['message' => 'Invalid Google token'], 401);
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Google authentication failed',
                'error' => $e->getMessage()
            ], 401);
        }
    }
}
