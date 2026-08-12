<?php

use App\Models\User;
// THIS LINE IS CRITICAL:
use Illuminate\Foundation\Testing\RefreshDatabase;
use function Pest\Laravel\postJson;

// THIS LINE ACTIVATES IT:
uses(RefreshDatabase::class);

test('student can login with valid credentials', function () {
    $student = User::factory()->create([
        'email' => 'student@test.com',
        'password' => bcrypt('password123'),
        'role' => 'student'
    ]);

    $response = postJson('/api/auth/student/login', [
        'email' => 'student@test.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(200)
             ->assertJsonStructure(['data' => ['token']]);
});

test('student cannot login with wrong password', function () {
    User::factory()->create([
        'email' => 'student@test.com',
        'password' => bcrypt('password123'),
    ]);

    $response = postJson('/api/auth/student/login', [
        'email' => 'student@test.com',
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(401);
});