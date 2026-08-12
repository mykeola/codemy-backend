<?php

namespace App\Modules\Certificate\Services;

use App\Modules\Course\Models\Course;
use App\Modules\Student\Models\CertificateAttempt;
use App\Modules\Certificate\Models\Certificate;
use App\Modules\Admin\Models\SystemSetting;
use Illuminate\Support\Str;

class CertificateService
{
    private function resolveCourse($identifier)
    {
        $query = Course::withCount('lessons');
        return is_numeric($identifier) 
            ? $query->where('id', $identifier)->firstOrFail() 
            : $query->where('slug', $identifier)->firstOrFail();
    }

    private function fetchOrCreateAttempt($userId, $courseId)
    {
        return CertificateAttempt::firstOrCreate(
            ['user_id' => $userId, 'course_id' => $courseId]
        );
    }

    private function fetchAttempt($userId, $courseId)
    {
        return CertificateAttempt::where('user_id', $userId)
            ->where('course_id', $courseId)
            ->first();
    }

    private function getProgress($course, $user)
    {
        $completedCount = $user->completedLessons()->where('lessons.course_id', $course->id)->count();

        $totalLessons = $course->lessons_count;

        return [
            'is_finished' => ($totalLessons > 0 && $completedCount >= $totalLessons),
            'percentage' => $totalLessons > 0 ? round(($completedCount / $totalLessons) * 100) : 0
        ];
    }

    private function processAttemptDeduction($recordId)
    {
        $incremented = CertificateAttempt::where('id', $recordId)
            ->where('attempt_count', '<', 3)
            ->increment('attempt_count');

        if (!$incremented) {
            CertificateAttempt::where('id', $recordId)
                ->where('paid_attempts_balance', '>', 0)
                ->decrement('paid_attempts_balance');
        }
    }

    private function generatePermanentCertificate($userId, $courseId)
    {
        return Certificate::firstOrCreate(
            ['user_id' => $userId, 'course_id' => $courseId],
            [
                'certificate_code' => 'CERT-' . strtoupper(Str::random(10)),
                'issued_at' => now(),
            ]
        );
    }

    private function getSettings()
    {
        $settings = optional(SystemSetting::current());
        return [
            'cost' => $settings->certificate_cost ?? 1000,
            'platform_name' => $settings->platform_name ?? 'Codemy'
        ];
    }

    public function processDownloadRequest($user, $courseIdentifier)
    {
        $course = $this->resolveCourse($courseIdentifier);
        $record = $this->fetchOrCreateAttempt($user->id, $course->id);
        
        $progress = $this->getProgress($course, $user);
        $settings = $this->getSettings();

        // Check if finished
        if (!$progress['is_finished']) {
            return [
                'status' => 403,
                'data' => [
                    'message' => "Course not completed. Progress is {$progress['percentage']}%.",
                    'attempts_remaining' => max(0, 3 - $record->attempt_count)
                ]
            ];
        }

        // Check lock status
        if ($record->attempt_count >= 3 && $record->paid_attempts_balance <= 0) {
             return [
                 'status' => 402,
                 'data' => [
                     'message' => 'You have exhausted your 3 free downloads.',
                     'action_required' => 'payment',
                     'cost' => $settings['cost']
                 ]
             ];
        }

        // Consume attempt
        $this->processAttemptDeduction($record->id);
        
        // Generate permanently
        $certificate = $this->generatePermanentCertificate($user->id, $course->id);

        return [
            'status' => 200,
            'pdf_data' => [
                'student_name' => $user->name,
                'course_title' => $course->title,
                'date' => $certificate->issued_at->format('d M, Y'), 
                'certificate_id' => $certificate->certificate_code, 
                'platform_name' => $settings['platform_name']
            ],
            'filename' => 'Certificate-' . ($course->slug ?? Str::slug($course->title)) . '.pdf'
        ];
    }

    public function processRetryRequest($user, $courseIdentifier)
    {
        $course = $this->resolveCourse($courseIdentifier);
        $record = $this->fetchAttempt($user->id, $course->id);
        
        if (!$record || $record->attempt_count < 3) {
            return [
                'status' => 400,
                'data' => ['message' => 'You still have free attempts left.']
            ];
        }

        return [
            'status' => 200,
            'data' => [
                'course_id' => $course->id, 
                'cost' => $this->getSettings()['cost'],
                'status' => 'ready_for_payment'
            ]
        ];
    }
}
