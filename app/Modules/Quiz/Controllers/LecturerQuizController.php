<?php

namespace App\Modules\Quiz\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Quiz\Models\Assignment;
use App\Modules\Quiz\Models\Question;
use App\Modules\Quiz\Models\QuizAttempt; // Import this
use Illuminate\Support\Facades\Auth; // Import this
use Illuminate\Http\Request;
use App\Modules\Course\Models\Lesson; // <--- Import Lesson

class LecturerQuizController extends Controller
{
    // 1. Create the Assignment Container
    public function storeAssignment(Request $request)
    {
        $validated = $request->validate([
            'lesson_id' => 'required|exists:lessons,id',
            'title' => 'required|string',
            'questions_to_show' => 'required|integer' // e.g., 10
        ]);

        $assignment = Assignment::create($validated);

        // 2. 🔥 CRITICAL FIX: Update the Lesson to point to this Quiz
        $lesson = Lesson::find($validated['lesson_id']);
        if ($lesson) {
            $lesson->update([
                'type' => 'quiz',           // Tell frontend this is a quiz
                'quiz_id' => $assignment->id // Link to the assignment ID
            ]);
        }

        return response()->json($assignment, 201);
    }

    // 2. Add Questions (Supports Bulk Upload)
    public function storeQuestions(Request $request, $assignmentId)
    {
        $request->validate([
            'questions' => 'required|array',
            'questions.*.question_text' => 'required|string',
            'questions.*.options' => 'required|array', // ["A", "B", "C", "D"]
            'questions.*.correct_answer' => 'required|string',
        ]);

        $assignment = Assignment::findOrFail($assignmentId);
        
        foreach ($request->questions as $q) {
            $assignment->questions()->create($q);
        }

        return response()->json(['message' => 'Questions added successfully']);
    }

    public function myQuizzes()
    {
        $lecturerId = Auth::id();

        $quizzes = Assignment::whereHas('lesson.course', function($query) use ($lecturerId) {
                $query->where('lecturer_id', $lecturerId);
            })
            ->with(['lesson:id,title', 'lesson.course:id,title']) // Load context
            ->withCount('questions') // Count questions
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $quizzes]);
    }

    /**
     * 4. Get Results/Attempts for a specific Quiz
     */
    public function quizResults($id)
    {
        $lecturerId = Auth::id();

        // A. Security Check: Ensure this quiz actually belongs to the lecturer
        $quiz = Assignment::where('id', $id)
            ->whereHas('lesson.course', function($query) use ($lecturerId) {
                $query->where('lecturer_id', $lecturerId);
            })
            ->with('lesson:id,title')
            ->firstOrFail();

        // B. Fetch Attempts with Student Info
        // We assume 'user' relation exists on QuizAttempt model pointing to the Student
        $attempts = QuizAttempt::where('assignment_id', $id)
            ->with('user:id,name,email') // Only fetch necessary student fields
            ->orderBy('score', 'desc') // Show highest scores first
            ->get();

        return response()->json([
            'quiz_title' => $quiz->title,
            'lesson_title' => $quiz->lesson->title,
            'attempts' => $attempts
        ]);
    }
}