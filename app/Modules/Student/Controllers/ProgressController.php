<?php

namespace App\Modules\Student\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Modules\Course\Models\Course;
use Illuminate\Support\Facades\Auth;

class ProgressController extends Controller
{
    // Mark a lesson as complete
    public function markAsComplete(Request $request, $lessonId)
    {
        $user = Auth::user();
        $user->completedLessons()->syncWithoutDetaching([$lessonId => ['completed_at' => now()]]);

        return response()->json(['message' => 'Progress saved']);
    }

    // Get Progress for a specific course
    public function getCourseProgress($id) // <--- Variable name is now $id
    {
        $user = Auth::user();

        // 1. Resolve Course (Handle Slug vs ID safely)
        $query = Course::withCount('lessons');
        
        if (is_numeric($id)) {
            $query->where('id', $id);
        } else {
            $query->where('slug', $id);
        }
        
        $course = $query->firstOrFail();

        // 2. Get Completed Lessons
        // We select 'lessons.id' to return objects like [{"id": 1}, {"id": 2}]
        // This prevents your React code (map l => l.id) from crashing.
        $completedLessons = $user->completedLessons()
            ->where('course_id', $course->id)
            ->get(['lessons.id']);

        // 3. Calculate Stats
        $completedCount = $completedLessons->count();
        $totalLessons = $course->lessons_count;
        $percent = $totalLessons > 0 ? round(($completedCount / $totalLessons) * 100) : 0;

        return response()->json([
            'course_title' => $course->title,
            'completed_lessons' => $completedLessons, 
            'completed_count' => $completedCount,
            'total_lessons' => $totalLessons,
            'percent_complete' => $percent
        ]);
    }
}