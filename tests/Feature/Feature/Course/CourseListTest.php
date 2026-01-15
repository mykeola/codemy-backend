<?php

use App\Modules\Course\Models\Course;
use App\Models\User;
use App\Modules\Lecturer\Models\Lecturer; // <--- NEW IMPORT
use Illuminate\Foundation\Testing\RefreshDatabase;
use function Pest\Laravel\getJson;
use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

test('guest can view course list', function () {
    // 1. Setup: Create a REAL Lecturer (not a User)
    $lecturer = Lecturer::factory()->create();
    
    Course::factory()->create([
        'lecturer_id' => $lecturer->id,
        'is_published' => true, 
        'title' => 'Public Course'
    ]);

    // 2. Act: Guest visits the endpoint (No login)
    $response = getJson('/api/courses');

    // 3. Assert: Expect 200 OK (Success) and data
    $response->assertStatus(200)
             ->assertJsonStructure(['data'])
             ->assertJsonFragment(['title' => 'Public Course']); 
});

test('student can view published courses', function () {
    $student = User::factory()->create(['role' => 'student']);
    
    // Create a REAL Lecturer
    $lecturer = Lecturer::factory()->create();

    // Create 3 courses belonging to this lecturer
    Course::factory()->count(3)->create([
        'lecturer_id' => $lecturer->id,
        'is_published' => true,
    ]);

    // Login as student
    $response = actingAs($student)->getJson('/api/courses');

    $response->assertStatus(200)
             ->assertJsonCount(3, 'data');
});