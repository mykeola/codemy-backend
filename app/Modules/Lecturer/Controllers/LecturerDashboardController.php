<?php

namespace App\Modules\Lecturer\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Modules\Course\Models\Course;

class LecturerDashboardController extends Controller
{
    public function index(Request $request)
    {
        $lecturerId = $request->user()->id;

        // 1. Total Courses
        $totalCourses = Course::where('lecturer_id', $lecturerId)->count();

        // 2. Total Students (Count unique users who bought this lecturer's courses)
        $totalStudents = DB::table('course_user')
            ->join('courses', 'course_user.course_id', '=', 'courses.id')
            ->where('courses.lecturer_id', $lecturerId)
            ->distinct('course_user.user_id')
            ->count('course_user.user_id');

        // 3. Total Earnings (Sum price_paid for this lecturer's courses)
        // Note: If you implement a split (e.g. 80/20), calculate that here.
        // For now, we assume simple sum of sales.
        $totalEarnings = DB::table('course_user')
            ->join('courses', 'course_user.course_id', '=', 'courses.id')
            ->where('courses.lecturer_id', $lecturerId)
            ->sum('course_user.price_paid');

        // 4. Average Rating (If you have a reviews table)
        // $avgRating = ... 
        $avgRating = 4.8; // Placeholder

        return response()->json([
            'total_courses' => $totalCourses,
            'total_students' => $totalStudents,
            'total_earnings' => $totalEarnings,
            'avg_rating' => $avgRating
        ]);
    }
}