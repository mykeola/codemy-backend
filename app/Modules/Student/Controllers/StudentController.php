<?php

namespace App\Modules\Student\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Modules\Quiz\Models\QuizAttempt;
use App\Modules\Course\Models\Lesson; // This import is assumed
use App\Modules\Certificate\Models\Certificate;
use Carbon\Carbon; // 👈 Add this line
use Illuminate\Support\Facades\DB;
use App\Modules\Admin\Models\SystemSetting;

class StudentController extends Controller
{
    // Fetches all the necessary data for the student dashboard stats cards
    public function getDashboardStats()
    {
        $user = Auth::user();

        // 1. Courses Enrolled
        // Requires User::purchasedCourses()
        $coursesEnrolled = $user->purchasedCourses()->count();
        
        // 2. Hours Learned (Safely handled with try/catch)
        $totalHoursLearned = 0;
        try {
            // Requires User::completedLessons() and Lesson table to have 'duration_minutes'
            $totalMinutesLearned = $user->completedLessons()
                ->sum('duration_minutes'); 
            
            $totalHoursLearned = round($totalMinutesLearned / 60, 1);
        } catch (\Throwable $e) {
            // Log the error but continue execution, defaulting to 0
            \Log::error("Dashboard Error: Failed to calculate hours learned.", ['exception' => $e->getMessage()]);
            $totalHoursLearned = 0; 
        }

        // 3. Certificates Earned (Permanently set to 0 as the module/relationship is missing)
        $certificatesEarned = Certificate::where('user_id', $user->id)->count();

        // 4. Average Quiz Score
        // Requires App\Modules\Quiz\Models\QuizAttempt
        $avgQuizScore = QuizAttempt::where('user_id', $user->id)->avg('score');
        $avgQuizScore = round($avgQuizScore ?? 0, 0); 

        // 5. Enrollment Quota
        $settings = SystemSetting::current();
        $limit = $user->is_subscriber ? $settings->premium_monthly_quota : $settings->free_tier_monthly_quota;
        $used = $user->purchasedCourses()
            ->wherePivot('access_type', 'enrolled')
            ->wherePivot('created_at', '>=', now()->startOfMonth())
            ->count();
        $quota_percent = $limit > 0 ? round(($used / $limit) * 100) : 0;
        return response()->json([
            'stats' => [
                'enrolled' => [
                    'value' => $coursesEnrolled,
                    'change' => '+2.5%', 
                    'isPositive' => true
                ],
                'hours' => [
                    'value' => $totalHoursLearned,
                    'change' => '+1.2%', 
                    'isPositive' => true
                ],
                'certificates' => [
                    'value' => $certificatesEarned,
                    'change' => '0.0%', 
                    'isPositive' => true
                ],
                'quiz_score' => [
                    'value' => $avgQuizScore . '%',
                    'change' => '-1.5%', 
                    'isPositive' => ($avgQuizScore >= 80)
                ],
            ],
            'quota' => [
                'limit' => $limit,
                'used' => $used,
                'remaining' => max(0, $limit - $used),
                'percent' => $quota_percent,
                'tier' => $user->is_subscriber ? 'Premium' : 'Free Tier'
            ]
        ]);
    }

    public function getEnrolledCourses()
    {
        $user = Auth::user();

        // Fetch courses the user has purchased/enrolled in
        $courses = $user->purchasedCourses()
            ->with(['lecturer', 'lessons']) // Eager load to avoid N+1
            ->get()
            ->map(function ($course) use ($user) {
                
                // 1. Total Lessons in Course
                $totalLessons = $course->lessons->count();

                // 2. Completed Lessons by User for this specific Course
                // We assume 'completedLessons' is a BelongsToMany relationship on User model
                // Filter completed lessons that belong to this course's lesson IDs
                $completedCount = $user->completedLessons()
                    ->whereIn('lesson_id', $course->lessons->pluck('id'))
                    ->count();

                // 3. Calculate Percentage
                $progress = $totalLessons > 0 
                    ? round(($completedCount / $totalLessons) * 100) 
                    : 0;

                // Append calculated fields
                $course->progress = $progress;
                $course->total_lessons = $totalLessons;
                $course->completed_lessons = $completedCount;
                
                // Return cleaned object
                return $course;
            })
            // Optional: Sort by recently accessed or progress
            ->sortByDesc('updated_at') 
            ->values();

        return response()->json(['data' => $courses]);
    }

    /**
     * ✅ NEW: Fetch Learning Activity (Last 7 Days)
     */
    public function getLearningActivity()
    {
        $user = Auth::user();
        $days = [];
        
        // 1. Generate last 7 days structure
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $days[$date] = [
                'day' => Carbon::parse($date)->format('D'), // Mon, Tue...
                'count' => 0
            ];
        }

        // 2. Query DB for completed lessons in this range
        // Assuming 'lesson_user' pivot table has timestamps
        $activity = DB::table('lesson_user')
            ->where('user_id', $user->id)
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->groupBy('date')
            ->get();

        // 3. Merge DB data into days array
        foreach ($activity as $act) {
            if (isset($days[$act->date])) {
                $days[$act->date]['count'] = $act->count;
            }
        }

        return response()->json(['data' => array_values($days)]);
    }

    public function updateProfile(Request $request)
{
    $user = $request->user();

    $request->validate([
        'name' => 'required|string|max:255',
        'avatar' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif|max:5120', // Increased to 5MB

    ]);

    $user->name = $request->name;

    if ($request->hasFile('avatar')) {
        // Delete old avatar if needed
        // if ($user->avatar) Storage::disk('public')->delete($user->avatar);
        
        $path = $request->file('avatar')->store('avatars', 'public');
        $user->avatar = $path; // Or asset('storage/'.$path) depending on your model
    }

    $user->save();

    return response()->json([
        'message' => 'Profile updated',
        'user' => $user
    ]);
}
}