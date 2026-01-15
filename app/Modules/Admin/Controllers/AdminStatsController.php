<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class AdminStatsController extends Controller
{
    public function index()
    {
        // 1. Total Revenue (Sum of all completed purchases)
        $totalRevenue = DB::table('course_user')->sum('price_paid');

        // 2. Total Students (Unique users who bought something)
        $totalStudents = DB::table('course_user')->distinct('user_id')->count();

        // 3. Total Courses
        $totalCourses = DB::table('courses')->count();

        return response()->json([
            'total_revenue' => $totalRevenue,
            'total_students' => $totalStudents,
            'total_courses' => $totalCourses
        ]);
    }
}