<?php

namespace Tests\Feature\Feature\Course;

use Tests\TestCase;
// KEY CHANGE 1: Import the Lecturer Model
use App\Modules\Lecturer\Models\Lecturer; 
use App\Modules\Course\Models\Course;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CourseCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_lecturer_can_create_a_course_with_thumbnail()
    {
        Storage::fake('public');

        // KEY CHANGE 2: Create a REAL Lecturer using the new factory
        $lecturer = Lecturer::factory()->create();

        // KEY CHANGE 3: Act as the lecturer using 'sanctum' guard
        $response = $this->actingAs($lecturer, 'sanctum')
                         ->postJson('/api/courses', [
                             'title' => 'Mastering Laravel',
                             'description' => 'Best course ever.',
                             'price' => 5000,
                             'thumbnail' => UploadedFile::fake()->image('course.jpg'),
                             // Note: In a real app, you normally infer ID from Auth::id(), 
                             // but your controller might validate this field.
                             'lecturer_id' => $lecturer->id 
                         ]);

        $response->assertStatus(201); // Created

        $this->assertDatabaseHas('courses', [
            'title' => 'Mastering Laravel',
            'lecturer_id' => $lecturer->id
        ]);
    }

    public function test_lecturer_can_add_a_lesson_to_a_course()
    {
        $lecturer = Lecturer::factory()->create();
        
        // Ensure the course belongs to this lecturer
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id]);

        $response = $this->actingAs($lecturer, 'sanctum')
                         ->postJson("/api/courses/{$course->id}/lessons", [
                             'title' => 'Lesson 1: Installation',
                             'video_url' => 'https://youtube.com/something',
                             'duration_minutes' => 10,
                             'position' => 1,
                             'is_preview' => true
                         ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('lessons', [
            'title' => 'Lesson 1: Installation',
            'course_id' => $course->id
        ]);
    }
}