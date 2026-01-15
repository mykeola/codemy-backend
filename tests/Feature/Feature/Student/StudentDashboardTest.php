<?php

namespace Tests\Feature\Feature\Student;

use Tests\TestCase;
use App\Models\User;
use App\Modules\Course\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StudentDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_my_courses_list()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        // Manually attach user to course
        $user->purchasedCourses()->attach($course->id, ['access_type' => 'purchased', 'price_paid' => 1000]);

        $this->actingAs($user)
             ->getJson('/api/student/courses')
             ->assertStatus(200)
             ->assertJsonFragment(['title' => $course->title]);
    }

    public function test_subscriber_can_enroll_in_pool_course()
    {
        // 1. Create Subscriber
        $subscriber = User::factory()->create(['is_subscriber' => true]);
        
        // 2. Create "Pool" Course (Not Free Tier, but Price is Null/0)
        $poolCourse = Course::factory()->create([
            'is_free_tier' => false, 
            'price' => null
        ]);

        // 3. Attempt Enroll
        $this->actingAs($subscriber)
             ->postJson("/api/student/courses/{$poolCourse->id}/enroll")
             ->assertStatus(200)
             ->assertJson(['message' => 'Enrolled successfully']);

        // 4. Verify DB
        $this->assertDatabaseHas('course_user', [
            'user_id' => $subscriber->id,
            'course_id' => $poolCourse->id,
            'access_type' => 'enrolled'
        ]);
    }

    public function test_non_subscriber_cannot_enroll_in_paid_course()
    {
        $user = User::factory()->create(['is_subscriber' => false]);
        $paidCourse = Course::factory()->create(['price' => 5000]);

        $this->actingAs($user)
             ->postJson("/api/student/courses/{$paidCourse->id}/enroll")
             ->assertStatus(403);
    }
}