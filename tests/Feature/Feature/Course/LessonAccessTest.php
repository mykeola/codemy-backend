<?php

use App\Modules\Course\Models\Course;
use App\Modules\Course\Models\Lesson; // <--- Make sure this matches your path
use Illuminate\Foundation\Testing\RefreshDatabase;
use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

test('guest can see preview video but cannot see locked video', function () {
    // 1. Setup: Create a Course
    $course = Course::factory()->create(['is_published' => true]);
    
    // 2. Setup: Create a LOCKED Lesson (Premium)
    $lockedLesson = Lesson::factory()->create([
        'course_id' => $course->id,
        'title' => 'Premium Secret',
        'is_preview' => false,
        'video_url' => 'https://secret-video.com/123'
    ]);
    
    // 3. Setup: Create a PREVIEW Lesson (Free)
    $previewLesson = Lesson::factory()->create([
        'course_id' => $course->id,
        'title' => 'Free Teaser',
        'is_preview' => true,
        'video_url' => 'https://public-video.com/abc'
    ]);

    // 4. Act: Guest visits the course page
    $response = getJson("/api/courses/{$course->id}");

    // 5. Assert: Status OK
    $response->assertStatus(200);

    // CHECK 1: The PREVIEW lesson should show its video URL
    $response->assertJsonFragment([
        'id' => $previewLesson->id,
        'video_url' => 'https://public-video.com/abc' // We expect to see this
    ]);

    // CHECK 2: The LOCKED lesson should NOT show its video URL
    // We check that the URL string is completely missing from the JSON response
    $response->assertJsonMissing([
        'video_url' => 'https://secret-video.com/123'
    ]);
});