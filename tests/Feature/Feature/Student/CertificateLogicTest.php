<?php

// namespace Tests\Feature\Feature\Student;

// use Tests\TestCase;
// use App\Models\User;
// use App\Modules\Course\Models\Course;
// use App\Modules\Course\Models\Lesson;
// use App\Modules\Student\Models\CertificateAttempt;
// use Illuminate\Foundation\Testing\RefreshDatabase;

// class CertificateLogicTest extends TestCase
// {
//     use RefreshDatabase;

//     /**
//      * Scenario 1: User has < 70% progress.
//      * Expectation: 403 Forbidden + Attempt count increments.
//      */
//     public function test_fails_if_progress_below_70_percent()
//     {
//         $user = User::factory()->create();
//         $course = Course::factory()->create();
//         // Create 10 lessons
//         $lessons = Lesson::factory()->count(10)->create(['course_id' => $course->id]);

//         // User completes only 5 (50%)
//         foreach ($lessons->take(5) as $lesson) {
//             $user->completedLessons()->attach($lesson->id);
//         }

//         $this->actingAs($user)
//              ->get("/api/student/courses/{$course->id}/certificate")
//              ->assertStatus(403)
//              ->assertJsonFragment(['attempts_remaining' => 2]); // Started at 3, failed 1, now 2 left

//         // Verify DB incremented
//         $this->assertDatabaseHas('certificate_attempts', [
//             'user_id' => $user->id,
//             'attempt_count' => 1
//         ]);
//     }

//     /**
//      * Scenario 2: User exhausts 3 free attempts.
//      * Expectation: 402 Payment Required.
//      */
//     public function test_blocks_user_after_3_failed_attempts()
//     {
//         $user = User::factory()->create();
//         $course = Course::factory()->create();
//         Lesson::factory()->count(10)->create(['course_id' => $course->id]); // 0% progress

//         // Simulate 3 previous failures in DB
//         CertificateAttempt::create([
//             'user_id' => $user->id,
//             'course_id' => $course->id,
//             'attempt_count' => 3,
//             'paid_attempts_balance' => 0
//         ]);

//         $this->actingAs($user)
//              ->get("/api/student/courses/{$course->id}/certificate")
//              ->assertStatus(402) // Payment Required
//              ->assertJsonFragment(['action_required' => 'payment']);
//     }

//     /**
//      * Scenario 3: User buys a retry and tries again.
//      * Expectation: Attempt succeeds (if score good) OR deducts paid balance (if score bad).
//      */
//     public function test_uses_paid_balance_if_free_attempts_exhausted()
//     {
//         $user = User::factory()->create();
//         $course = Course::factory()->create();
//         Lesson::factory()->count(10)->create(['course_id' => $course->id]); // 0% progress

//         // Simulate 3 failures BUT 1 paid retry available
//         CertificateAttempt::create([
//             'user_id' => $user->id,
//             'course_id' => $course->id,
//             'attempt_count' => 3,
//             'paid_attempts_balance' => 1 // User paid 1000 naira
//         ]);

//         // User fails again (0% progress)
//         $this->actingAs($user)
//              ->get("/api/student/courses/{$course->id}/certificate")
//              ->assertStatus(403);

//         // Verify paid balance was deducted
//         $this->assertDatabaseHas('certificate_attempts', [
//             'user_id' => $user->id,
//             'paid_attempts_balance' => 0 // Deducted
//         ]);
//     }

//     /**
//      * Scenario 4: Success (100% progress).
//      * Expectation: Download PDF.
//      */
//     public function test_downloads_pdf_if_requirements_met()
//     {
//         $user = User::factory()->create();
//         $course = Course::factory()->create();
//         $lessons = Lesson::factory()->count(10)->create(['course_id' => $course->id]);

//         // User completes ALL lessons (100%)
//         foreach ($lessons as $lesson) {
//             $user->completedLessons()->attach($lesson->id);
//         }

//         $this->actingAs($user)
//              ->get("/api/student/courses/{$course->id}/certificate")
//              ->assertStatus(200)
//              ->assertHeader('content-type', 'application/pdf');
//     }
// }


namespace Tests\Feature\Feature\Student;

use Tests\TestCase;
use App\Models\User;
use App\Modules\Course\Models\Course;
use App\Modules\Course\Models\Lesson;
use App\Modules\Student\Models\CertificateAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CertificateLogicTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Scenario 1: User has < 70% progress.
     * Expectation: 403 Forbidden + Attempt count increments.
     */
    public function test_fails_if_progress_below_70_percent()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        // Create 10 lessons
        $lessons = Lesson::factory()->count(10)->create(['course_id' => $course->id]);

        // User completes only 5 (50%)
        foreach ($lessons->take(5) as $lesson) {
            $user->completedLessons()->attach($lesson->id);
        }

        $this->actingAs($user)
             ->get("/api/student/courses/{$course->id}/certificate")
             ->assertStatus(403)
             ->assertJsonFragment(['attempts_remaining' => 2]); // Started at 3, failed 1, now 2 left

        // Verify DB incremented
        $this->assertDatabaseHas('certificate_attempts', [
            'user_id' => $user->id,
            'attempt_count' => 1
        ]);
    }

    /**
     * Scenario 2: User exhausts 3 free attempts.
     * Expectation: 402 Payment Required.
     */
    public function test_blocks_user_after_3_failed_attempts()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $lessons = Lesson::factory()->count(10)->create(['course_id' => $course->id]); 

        // FIX: User MUST have passing progress to reach the "Lock" check.
        // Otherwise, they just get the "Not Eligible" (403) error first.
        foreach ($lessons as $lesson) {
            $user->completedLessons()->attach($lesson->id);
        }

        // Simulate 3 previous failures in DB
        CertificateAttempt::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'attempt_count' => 3,
            'paid_attempts_balance' => 0
        ]);

        $this->actingAs($user)
             ->get("/api/student/courses/{$course->id}/certificate")
             ->assertStatus(402) // Payment Required
             ->assertJsonFragment(['action_required' => 'payment']);
    }

    /**
     * Scenario 3: User buys a retry and tries again.
     * Expectation: Attempt succeeds (if score good) OR deducts paid balance (if score bad).
     */
    public function test_uses_paid_balance_if_free_attempts_exhausted()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        Lesson::factory()->count(10)->create(['course_id' => $course->id]); // 0% progress

        // Simulate 3 failures BUT 1 paid retry available
        CertificateAttempt::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'attempt_count' => 3,
            'paid_attempts_balance' => 1 // User paid 1000 naira
        ]);

        // User fails again (0% progress)
        $this->actingAs($user)
             ->get("/api/student/courses/{$course->id}/certificate")
             ->assertStatus(403); // Still fails progress check

        // Verify paid balance was deducted
        $this->assertDatabaseHas('certificate_attempts', [
            'user_id' => $user->id,
            'paid_attempts_balance' => 0 // Deducted
        ]);
    }

    /**
     * Scenario 4: Success (100% progress).
     * Expectation: Download PDF.
     */
    public function test_downloads_pdf_if_requirements_met()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $lessons = Lesson::factory()->count(10)->create(['course_id' => $course->id]);

        // User completes ALL lessons (100%)
        foreach ($lessons as $lesson) {
            $user->completedLessons()->attach($lesson->id);
        }

        $this->actingAs($user)
             ->get("/api/student/courses/{$course->id}/certificate")
             ->assertStatus(200)
             ->assertHeader('content-type', 'application/pdf');
    }
}