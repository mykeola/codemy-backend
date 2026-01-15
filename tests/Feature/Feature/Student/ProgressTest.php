<?php

namespace Tests\Feature\Feature\Student;

use Tests\TestCase;
use App\Models\User;
use App\Modules\Course\Models\Course;
use App\Modules\Course\Models\Lesson;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProgressTest extends TestCase
{
    // usage of RefreshDatabase handles the migration reset for tests automatically
    use RefreshDatabase; 

    public function test_student_can_complete_lesson_and_see_correct_percentage()
    {
        // 1. Setup
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $lesson1 = Lesson::factory()->create(['course_id' => $course->id]);
        $lesson2 = Lesson::factory()->create(['course_id' => $course->id]);

        // 2. Action: Mark Lesson 1 as Complete
        $this->actingAs($user)
             ->postJson("/api/student/lessons/{$lesson1->id}/complete")
             ->assertStatus(200);

        // 3. Verification
        $this->assertDatabaseHas('lesson_completions', [
            'user_id' => $user->id,
            'lesson_id' => $lesson1->id
        ]);

        $response = $this->actingAs($user)
                         ->getJson("/api/student/courses/{$course->id}/progress");

        $response->assertStatus(200)
                 ->assertJson([
                     'total_lessons' => 2,
                     'completed_count' => 1,
                     'percent_complete' => 50
                 ]);
    }
}