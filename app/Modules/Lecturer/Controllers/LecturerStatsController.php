<?php

namespace App\Modules\Lecturer\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class LecturerStatsController extends Controller
{
    public function index()
    {
        $lecturerId = Auth::id(); // Get currently logged in lecturer

        // Get all course IDs owned by this lecturer
        $myCourseIds = DB::table('courses')->where('lecturer_id', $lecturerId)->pluck('id');

        // Sum revenue from 'course_user' strictly for these courses
        $totalEarnings = DB::table('course_user')
                            ->whereIn('course_id', $myCourseIds)
                            ->sum('price_paid');

        // Count enrollments
        $totalStudents = DB::table('course_user')
                            ->whereIn('course_id', $myCourseIds)
                            ->count();

        // Placeholder for Rating (Implement real logic later if you have a reviews table)
        $avgRating = 4.8;

        return response()->json([
            'total_earnings' => $totalEarnings,
            'total_students' => $totalStudents,
            'total_courses' => $myCourseIds->count(),
            'avg_rating' => $avgRating
        ]);
    }
}