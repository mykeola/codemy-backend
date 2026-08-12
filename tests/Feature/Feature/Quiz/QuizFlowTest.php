<?php

namespace Tests\Feature\Feature\Quiz;

use Tests\TestCase;
use App\Models\User;
use App\Modules\Course\Models\Course;
use App\Modules\Course\Models\Lesson;
use App\Modules\Quiz\Models\Assignment;
use App\Modules\Quiz\Models\Question;
use App\Modules\Lecturer\Models\Lecturer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class QuizFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_quiz_flow_from_creation_to_submission()
    {
        // 1. Setup Data
        $lecturerUser = Lecturer::factory()->create();
        $studentUser = User::factory()->create();
        
        $course = Course::factory()->create([
            'lecturer_id' => $lecturerUser->id,
        ]);
        
        $lesson = Lesson::factory()->create([
            'course_id' => $course->id,
            'title' => 'Intro to Testing',
        ]);

        // ==========================================
        // LECTURER: Create Assignment
        // ==========================================
        $assignmentPayload = [
            'lesson_id' => $lesson->id,
            'title' => 'Testing Basics Quiz',
            'questions_to_show' => 2
        ];

        $response = $this->actingAs($lecturerUser, 'sanctum')
            ->postJson('/api/quiz/create', $assignmentPayload);

        $response->assertStatus(201)
            ->assertJsonFragment(['title' => 'Testing Basics Quiz']);

        $assignmentId = $response->json('id');

        // Check if lesson was updated
        $this->assertDatabaseHas('lessons', [
            'id' => $lesson->id,
            'type' => 'quiz',
            'quiz_id' => $assignmentId
        ]);

        // ==========================================
        // LECTURER: Add Questions
        // ==========================================
        $questionsPayload = [
            'questions' => [
                [
                    'question_text' => 'What does PHP stand for?',
                    'options' => [
                        ['id' => 'A', 'text' => 'Personal Home Page'],
                        ['id' => 'B', 'text' => 'PHP: Hypertext Preprocessor'],
                    ],
                    'correct_answer' => 'B'
                ],
                [
                    'question_text' => 'Which tool is used for testing in Laravel?',
                    'options' => [
                        ['id' => 'A', 'text' => 'Pest'],
                        ['id' => 'B', 'text' => 'Django'],
                    ],
                    'correct_answer' => 'A'
                ]
            ]
        ];

        $response = $this->actingAs($lecturerUser, 'sanctum')
            ->postJson("/api/quiz/{$assignmentId}/questions", $questionsPayload);

        $response->assertStatus(200);

        // Fetch questions to get their actual database IDs
        $questions = Question::where('assignment_id', $assignmentId)->get();
        $this->assertCount(2, $questions);
        $q1 = $questions->where('question_text', 'What does PHP stand for?')->first();
        $q2 = $questions->where('question_text', 'Which tool is used for testing in Laravel?')->first();

        // ==========================================
        // STUDENT: Start Quiz
        // ==========================================
        $response = $this->actingAs($studentUser, 'sanctum')
            ->getJson("/api/quiz/{$assignmentId}/start");

        $response->assertStatus(200)
            ->assertJsonFragment(['title' => 'Testing Basics Quiz'])
            ->assertJsonMissing(['correct_answer']); // Security check

        // ==========================================
        // STUDENT: Submit Answers
        // ==========================================
        $answersPayload = [
            'answers' => [
                $q1->id => 'B', // Correct
                $q2->id => 'B', // Incorrect (Picked Django, should be Pest/A)
            ]
        ];

        $response = $this->actingAs($studentUser, 'sanctum')
            ->postJson("/api/quiz/{$assignmentId}/submit", $answersPayload);

        // Score should be 50%
        $response->assertStatus(200)
            ->assertJson([
                'score' => 50,
                'passed' => false,
            ]);

        // Verify Attempt was saved
        $this->assertDatabaseHas('quiz_attempts', [
            'user_id' => $studentUser->id,
            'assignment_id' => $assignmentId,
            'score' => 50,
        ]);

        // ==========================================
        // LECTURER: View Results
        // ==========================================
        $response = $this->actingAs($lecturerUser, 'sanctum')
            ->getJson("/api/quiz/lecturer/{$assignmentId}/results");

        $response->assertStatus(200)
            ->assertJsonFragment(['quiz_title' => 'Testing Basics Quiz']);
    }
}
