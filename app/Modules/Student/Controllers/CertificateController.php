<?php

namespace App\Modules\Student\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Course\Models\Course;
use App\Modules\Student\Models\CertificateAttempt;
use App\Modules\Certificate\Models\Certificate; // Ensure this model exists
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Modules\Admin\Models\SystemSetting;

class CertificateController extends Controller
{
    public function download(Request $request, $courseId)
    {
        $user = Auth::user();

        // 1. SMART FIND (Handle ID vs Slug)
        $query = Course::withCount('lessons');

        if (is_numeric($courseId)) {
            $query->where('id', $courseId);
        } else {
            $query->where('slug', $courseId);
        }

        $course = $query->firstOrFail(); 

        // 2. Get or Create Attempt Record (Tracking downloads)
        $record = CertificateAttempt::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id]
        );

        // 3. Calculate Progress
        $completedCount = $user->completedLessons()->where('course_id', $course->id)->count();
        $totalLessons = $course->lessons_count;
        $percentage = $totalLessons > 0 ? ($completedCount / $totalLessons) * 100 : 0;

        // --- CHECK: ENSURE 100% COMPLETION ---
        if ($percentage < 100) {
            return response()->json([
                'message' => "Course not completed. Progress is {$percentage}%.",
                'attempts_remaining' => 3 
            ], 403);
        }

        // 4. CHECK FOR LOCK STATUS (Max 3 free downloads)
        if ($record->attempt_count >= 3 && $record->paid_attempts_balance <= 0) {
             return response()->json([
                 'message' => 'You have exhausted your 3 free downloads.',
                 'action_required' => 'payment',
                 'cost' => 1000
             ], 402); 
        }
        
        // 5. UPDATE ATTEMPT COUNTS
        if ($record->attempt_count < 3) {
            $record->increment('attempt_count');
        } elseif ($record->paid_attempts_balance > 0) {
            $record->decrement('paid_attempts_balance');
        } 

        // 6. 🔥 CREATE OR RETRIEVE PERMANENT CERTIFICATE 🔥
        // This ensures the ID and Date don't change if they download it again later.
        $certificate = Certificate::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            [
                'certificate_code' => 'CERT-' . strtoupper(Str::random(10)),
                'issued_at' => now(),
            ]
        );

        $platformName = SystemSetting::current()->platform_name ?? 'Learners Platform'; // Fallback if DB empty

        // 7. Generate PDF
        $data = [
            'student_name' => $user->name,
            'course_title' => $course->title,
            'date' => $certificate->issued_at->format('d M, Y'), // Use stored date
            'certificate_id' => $certificate->certificate_code, 
            'platform_name' => $platformName
        ];

        $pdf = Pdf::loadView('certificates.default', $data);
        $pdf->setPaper('a4', 'landscape');
        // Stream download with a clean filename
        return $pdf->download('Certificate-' . $course->slug . '.pdf');
    }

    public function initiateRetry(Request $request, $courseId)
    {
        $user = Auth::user();
        
        // Resolve Course ID from Slug again
        $course = is_numeric($courseId) 
            ? Course::findOrFail($courseId) 
            : Course::where('slug', $courseId)->firstOrFail();

        $record = CertificateAttempt::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if (!$record || $record->attempt_count < 3) {
            return response()->json(['message' => 'You still have free attempts left.'], 400);
        }

        return response()->json([
            'course_id' => $course->id, // Pass actual ID to frontend
            'cost' => 1000,
            'status' => 'ready_for_payment'
        ]);
    }
}