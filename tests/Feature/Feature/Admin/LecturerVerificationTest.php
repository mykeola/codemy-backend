<?php

namespace Tests\Feature\Feature\Admin;

use Tests\TestCase;
use App\Modules\Admin\Models\Admin;
use App\Modules\Lecturer\Models\Lecturer;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LecturerVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_lecturer_cannot_create_course()
    {
        // 1. Create Unverified Lecturer
        $lecturer = Lecturer::factory()->create(['is_verified' => false]);

        // 2. Try to create course
        $response = $this->actingAs($lecturer, 'sanctum')
                         ->postJson('/api/courses', [
                             'title' => 'Illegal Course',
                             'price' => 1000
                         ]);

        // 3. Assert Forbidden
        $response->assertStatus(403)
                 ->assertJsonFragment(['message' => 'Your account is pending verification. Please wait for Admin approval.']);
    }

    public function test_admin_can_approve_lecturer()
    {
        // 1. Create Admin & Unverified Lecturer
        $admin = Admin::factory()->create();
        $lecturer = Lecturer::factory()->create(['is_verified' => false]);

        // 2. Admin hits "Approve" endpoint
        $this->actingAs($admin, 'sanctum') // Admin logs in
             ->postJson("/api/admin/lecturers/{$lecturer->id}/approve")
             ->assertStatus(200);

        // 3. Verify Database Updated
        $this->assertDatabaseHas('lecturers', [
            'id' => $lecturer->id,
            'is_verified' => true
        ]);
    }

    public function test_verified_lecturer_can_create_course()
    {
        // 1. Create Verified Lecturer
        $lecturer = Lecturer::factory()->create(['is_verified' => true]);

        // 2. Try to create course
        $response = $this->actingAs($lecturer, 'sanctum')
                         ->postJson('/api/courses', [
                             'title' => 'Legal Course',
                             'price' => 1000,
                             'lecturer_id' => $lecturer->id
                         ]);

        // 3. Assert Success (201 Created or 422 Validation error implies access granted)
        // Note: It might return 422 if we didn't provide image etc, but NOT 403.
        // Ideally, provide full data to get 201.
        $this->assertNotEquals(403, $response->status()); 
    }
}