<?php

namespace App\Modules\Quiz\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Quiz\Models\Assignment;
use App\Modules\Quiz\Models\QuizAttempt; // Ensure this model exists
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentQuizController extends Controller
{
    // 1. Start the Quiz
    public function start(Request $request, $id)
    {
        $user = Auth::user();

        // A. Check for existing attempts
        $existingAttempt = QuizAttempt::where('user_id', $user->id)
            ->where('assignment_id', $id)
            ->first();

        // FIX: Only block if they have already PASSED (Score >= 70)
        // If they failed previously, we let them fetch the questions again.
        if ($existingAttempt && $existingAttempt->score >= 70) {
            return response()->json([
                'message' => 'You have already passed this assignment.',
                'score' => $existingAttempt->score,
                'status' => 'completed',
                'passed' => true
            ]);
        }

        // B. Fetch Quiz Logic
        $assignment = Assignment::findOrFail($id);

        // RANDOMIZATION LOGIC:
        $questions = $assignment->questions()
            ->inRandomOrder()
            ->take($assignment->questions_to_show ?? 10) // Default to 10 if null
            ->get()
            ->makeHidden(['correct_answer']); // Hide correct answer for security

        return response()->json([
            'title' => $assignment->title,
            'questions' => $questions,
            // Let frontend know previous score if retaking
            'previous_score' => $existingAttempt ? $existingAttempt->score : null
        ]);
    }

    // 2. Submit & Grade
    public function submit(Request $request, $id)
    {
        $user = Auth::user();

        // FIX: Removed the "Prevent double submission" block. 
        // We now allow re-submission to improve scores.

        // B. Get Data
        $quiz = Assignment::with('questions')->findOrFail($id);
        $answers = $request->input('answers'); // Format: { question_id: option_id }
        
        // Safety Check
        if (!is_array($answers)) {
            return response()->json(['message' => 'Invalid answer format'], 400);
        }

        $score = 0;
        $total = $quiz->questions->count();
        $corrections = [];

        // C. Grade Loop
        foreach ($quiz->questions as $q) {
            $userAnswerId = $answers[$q->id] ?? null; // Get user's answer ID
            $isCorrect = false;

            // Compare IDs
            if ($userAnswerId && $userAnswerId == $q->correct_answer) {
                $score++;
                $isCorrect = true;
            }

            // Find the text for the user's selected option (for the correction report)
            // We parse the options JSON to find the matching text
            $options = is_string($q->options) ? json_decode($q->options, true) : $q->options;
            $userAnswerText = "No Answer";
            $correctAnswerText = "Unknown";

            if ($options && is_array($options)) {
                foreach ($options as $opt) {
                    // 🔥 FIX START: Handle both String and Object options safely
                    // If $opt is a string (e.g. "Paris"), the ID is "Paris"
                    // If $opt is an array (e.g. ["id"=>1, "text"=>"Paris"]), the ID is $opt['id']
                    $optId = is_array($opt) ? ($opt['id'] ?? null) : $opt;
                    $optText = is_array($opt) ? ($opt['option_text'] ?? $opt['text'] ?? '') : $opt;

                    // Match User's Answer
                    if ($optId == $userAnswerId) {
                        $userAnswerText = $optText;
                    }
                    // Match Correct Answer
                    if ($optId == $q->correct_answer) {
                        $correctAnswerText = $optText;
                    }
                    // 🔥 FIX END
                }
            }

            // Build Correction Data
            $corrections[] = [
                'question_id' => $q->id,
                'question_text' => $q->question_text,
                'is_correct' => $isCorrect,
                'user_answer_id' => $userAnswerId,
                'correct_answer_id' => $q->correct_answer,
                'user_text' => $userAnswerText, 
                'correct_text' => $correctAnswerText
            ];
        }

        // D. Calculate Percentage
        $percentage = $total > 0 ? round(($score / $total) * 100) : 0;

        // E. Save or Update Result to Database
        // FIX: Use updateOrCreate to handle retakes
        QuizAttempt::updateOrCreate(
            [
                'user_id' => $user->id,
                'assignment_id' => $id
            ],
            [
                'score' => $percentage, 
                'total_questions' => $total,
                'updated_at' => now()
            ]
        );

        return response()->json([
            'message' => 'Graded successfully',
            'score' => $percentage,
            'passed' => $percentage >= 70,
            'corrections' => $corrections
        ]);
    }
}