<?php

namespace Tests\Feature\Feature\Admin;

use Tests\TestCase;
use App\Modules\Admin\Models\Admin;
use App\Models\User; // Student model
use Illuminate\Foundation\Testing\RefreshDatabase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_successfully()
    {
        // 1. Create Admin
        $admin = Admin::factory()->create([
            'email' => 'boss@swiftmint.com',
            'password' => bcrypt('password123')
        ]);

        // 2. Attempt Login
        $response = $this->postJson('/api/admin/login', [
            'email' => 'boss@swiftmint.com',
            'password' => 'password123'
        ]);

        // 3. Assert Success
        $response->assertStatus(200)
                 ->assertJsonStructure(['data' => ['token', 'user' => ['role']]]);
    }

    public function test_student_cannot_login_as_admin()
    {
        // 1. Create a Student with the exact same email
        User::factory()->create([
            'email' => 'hacker@swiftmint.com',
            'password' => bcrypt('password123')
        ]);

        // 2. Try to login to Admin panel
        $response = $this->postJson('/api/admin/login', [
            'email' => 'hacker@swiftmint.com',
            'password' => 'password123'
        ]);

        // 3. Assert Failure (401)
        // Because the controller checks the 'admins' table, not 'users'
        $response->assertStatus(401);
    }
}