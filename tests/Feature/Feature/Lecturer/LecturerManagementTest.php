<?php

namespace Tests\Feature\Feature\Lecturer;

use Tests\TestCase;
use App\Modules\Lecturer\Models\Lecturer;
use App\Modules\Course\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LecturerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_lecturer_can_edit_own_course()
    {
        $lecturer = Lecturer::factory()->create(['is_verified' => true]);
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id, 'title' => 'Old Title']);

        $this->actingAs($lecturer, 'sanctum')
             ->putJson("/api/courses/{$course->id}", ['title' => 'New Title'])
             ->assertStatus(200);

        $this->assertDatabaseHas('courses', ['title' => 'New Title']);
    }

    public function test_lecturer_cannot_edit_others_course()
    {
        $me = Lecturer::factory()->create(['is_verified' => true]);
        $other = Lecturer::factory()->create();
        $course = Course::factory()->create(['lecturer_id' => $other->id]); // Belongs to 'other'

        $this->actingAs($me, 'sanctum')
             ->putJson("/api/courses/{$course->id}", ['title' => 'Hacked'])
             ->assertStatus(403);
    }

    public function test_lecturer_can_see_earnings()
    {
        $lecturer = Lecturer::factory()->create(['is_verified' => true]);
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id]);
        
        // Simulate a sale
        DB::table('course_user')->insert([
            'user_id' => User::factory()->create()->id,
            'course_id' => $course->id,
            'price_paid' => 5000,
            'access_type' => 'purchased'
        ]);

        $this->actingAs($lecturer, 'sanctum')
             ->getJson('/api/lecturer/stats')
             ->assertStatus(200)
             ->assertJson(['total_earnings' => 5000]);
    }
}