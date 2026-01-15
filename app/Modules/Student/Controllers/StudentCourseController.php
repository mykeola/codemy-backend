<?php

namespace App\Modules\Student\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Modules\Course\Models\Course;
use App\Modules\Earning\Services\EarningService;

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
            ->orderByPivot('created_at', 'desc')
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
    public function enroll(Request $request, $id, EarningService $earningService)
    {
        $user = Auth::guard('sanctum')->user();
        $course = Course::where('is_published', true)->findOrFail($id);

        // 1. Check if already enrolled
        if ($user->purchasedCourses()->where('course_id', $id)->exists()) {
            return response()->json(['message' => 'Already enrolled'], 200);
        }

        // 2. Check Eligibility
        $canEnroll = false;

        // A. Is it a Free Tier course?
        if ($course->is_free_tier) {
            $canEnroll = true;
        }
        // B. Is User a Subscriber AND Course is in Subscription Pool?
        elseif ($user->is_subscriber && ($course->price == 0 || $course->price == null)) {
            $canEnroll = true;
        }

        if ($canEnroll) {
            // 3. Add to Dashboard
            $user->purchasedCourses()->attach($course->id, [
                'access_type' => 'enrolled',
                'price_paid' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // 👇 NEW: TRIGGER ENGAGEMENT BONUS
            // Only trigger if this is a Subscriber accessing a Pool Course
            $isSubscriptionEnrollment = $user->is_subscriber 
            && !$course->is_free_tier
            && ($course->price == 0 || $course->price == null) 
            ;
            
            if ($isSubscriptionEnrollment) {
                $earningService->recordSubscriptionEngagement($course, $user->id);
            }

            return response()->json(['message' => 'Enrolled successfully']);
        }

        return response()->json([
            'message' => 'You cannot enroll in this course for free. Please subscribe.'
        ], 403);


    }
}