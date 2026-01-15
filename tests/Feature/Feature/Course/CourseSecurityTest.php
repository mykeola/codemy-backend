<?php

namespace Tests\Feature\Feature\Course;

use Tests\TestCase;
use App\Models\User; // Student Model
use Illuminate\Foundation\Testing\RefreshDatabase;

class CourseSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_create_a_course()
    {
        // 1. Create a regular Student
        $student = User::factory()->create();

        // 2. Try to hit the "Create Course" endpoint
        $response = $this->actingAs($student)
                         ->postJson('/api/courses', [
                             'title' => 'Hacked Course',
                             'price' => 1000,
                         ]);

        // 3. EXPECTATION: Should be Forbidden (403)
        // REALITY RIGHT NOW: Will likely be Created (201) or OK (200)
        $response->assertStatus(403);
    }
}