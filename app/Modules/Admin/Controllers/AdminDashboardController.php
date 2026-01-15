<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User; // Students
use App\Modules\Lecturer\Models\Lecturer;
use App\Modules\Earning\Models\Earning;
use App\Modules\Course\Models\Course;

class AdminDashboardController extends Controller
{
    public function index()
    {
        // 1. User Stats
        $totalStudents = User::count();
        $totalLecturers = Lecturer::count();
        $pendingLecturers = Lecturer::where('is_verified', false)->count();

        // 2. Financials (Using the 'platform_fee' column we created in Earning module)
        // If Earning model doesn't exist yet, default to 0 or use course_user table logic
        $totalPlatformRevenue = class_exists(Earning::class) 
            ? Earning::sum('platform_fee') 
            : 0; 
            
        $totalPayoutsPending = class_exists(Earning::class)
            ? Earning::where('status', 'pending')->sum('amount')
            : 0;

        // 3. Content Stats
        $totalCourses = Course::count();

        return response()->json([
            'stats' => [
                'students' => $totalStudents,
                'lecturers' => $totalLecturers,
                'pending_lecturers' => $pendingLecturers,
                'revenue' => $totalPlatformRevenue,
                'pending_payouts' => $totalPayoutsPending,
                'courses' => $totalCourses
            ]
        ]);
    }
}