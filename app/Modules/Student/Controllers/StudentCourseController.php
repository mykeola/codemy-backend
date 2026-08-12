<?php

namespace App\Modules\Student\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Modules\Course\Models\Course;
use App\Modules\Earning\Services\EarningService;
use App\Modules\Student\Services\EnrollmentService;

class StudentCourseController extends Controller
{
    /**
     * List all courses the student has enrolled in or purchased.
     * NOW INCLUDES: Progress Bar Calculation
     */
    public function index()
    {
        $user = Auth::guard('sanctum')->user();
        
        $myCourses = $user->purchasedCourses()
            ->with('lecturer')
            ->withCount('lessons') // <--- NEW: Get total lesson count efficiently
            ->orderBy('course_user.created_at', 'desc')
            ->get()
            ->map(function ($course) use ($user) {
                
                // 1. Count how many lessons THIS user has completed for THIS course
                // (Assumes you have a 'completedLessons' relationship on User)
                $completedCount = $user->completedLessons()
                    ->where('course_id', $course->id)
                    ->count();

                // 2. Calculate Percentage
                $total = $course->lessons_count;
                $percent = $total > 0 ? round(($completedCount / $total) * 100) : 0;

                // 3. Attach stats to the object so React can use them
                $course->progress_percent = $percent;
                $course->completed_lessons_count = $completedCount;
                
                return $course;
            });

        return response()->json([
            'data' => $myCourses
        ]);
    }

    /**
     * Allow Subscribers or Free Tier users to "Add" a course to their dashboard.
     */
    public function enroll(Request $request, $id, EnrollmentService $enrollmentService)
    {
        $user = Auth::guard('sanctum')->user();
        
        $result = $enrollmentService->enrollUserInCourse($user, $id);

        return response()->json(['message' => $result['message']], $result['status'] ?? 200);
    }


    /**
     * Ensure controller is as free as possible. use Resource is needed. 
     */

    /**
     * Get courses that the student is eligible to enroll in (Subscription Pool or Free Tier).
     */
    public function eligibleCourses()
    {
        $user = Auth::guard('sanctum')->user();
        
        $query = Course::where('is_published', true);
        
        if ($user->is_subscriber) {
            // Subscription pool: price is 0/null OR is_free_tier
            $query->where(function($q) {
                $q->whereNull('price')->orWhere('price', 0)->orWhere('is_free_tier', true);
            });
        } else {
            // Free tier: only is_free_tier
            $query->where('is_free_tier', true);
        }
        
        // Exclude already enrolled/purchased courses
        $alreadyEnrolledIds = $user->purchasedCourses()->pluck('course_id');
        $query->whereNotIn('id', $alreadyEnrolledIds);
        
        $courses = $query->with('lecturer')->latest()->get();
        
        return response()->json([
            'data' => $courses
        ]);
    }
}