<?php

namespace App\Modules\Student\Services;

use App\Modules\Course\Models\Course;
use App\Modules\Earning\Services\EarningService;
use App\Modules\Admin\Models\SystemSetting;

class EnrollmentService
{
    protected $earningService;

    public function __construct(EarningService $earningService)
    {
        $this->earningService = $earningService;
    }

    /**
     * Handles the logic for enrolling a student into a course.
     *
     * @param \App\Models\User $user
     * @param int $courseId
     * @return array
     */
    public function enrollUserInCourse($user, $courseId)
    {
        $course = Course::where('is_published', true)->findOrFail($courseId);

        // 1. Check if already enrolled
        if ($user->purchasedCourses()->where('course_id', $courseId)->exists()) {
            return [
                'success' => false,
                'status' => 200,
                'message' => 'Already enrolled'
            ];
        }
        // 2. Check Quota
        $settings = SystemSetting::current();
        $quota = $user->is_subscriber ? $settings->premium_monthly_quota : $settings->free_tier_monthly_quota;

        $currentMonthEnrollmentsCount = $user->purchasedCourses()
            ->wherePivot('access_type', 'enrolled')
            ->wherePivot('created_at', '>=', now()->startOfMonth())
            ->count();

        if ($currentMonthEnrollmentsCount >= $quota) {
            $tierName = $user->is_subscriber ? 'Premium' : 'free tier';
            return [
                'success' => false,
                'status' => 403,
                'message' => "You have reached your limit of {$quota} courses for this month on the {$tierName}."
            ];
        }

        // 3. Check Eligibility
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

            // Any enrollment by a subscriber consumes a quota slot and triggers a claim record
            if ($user->is_subscriber) {
                $claimRef = 'CLAIM-' . uniqid();
                // New logic: Pays 80% immediately for premium or 100% to platform for free tier
                $this->earningService->recordSubscriptionClaim($course, $user, $claimRef);
            }

            return [
                'success' => true,
                'status' => 200,
                'message' => 'Enrolled successfully'
            ];
        }

        return [
            'success' => false,
            'status' => 403,
            'message' => 'You cannot enroll in this course for free. Please subscribe.'
        ];
    }
    public function getQuotaStatus($user)
    {
        $settings = SystemSetting::current();
        $limit = $user->is_subscriber ? $settings->premium_monthly_quota : $settings->free_tier_monthly_quota;
        
        $used = $user->purchasedCourses()
            ->wherePivot('access_type', 'enrolled')
            ->wherePivot('created_at', '>=', now()->startOfMonth())
            ->count();

        return [
            'limit' => $limit,
            'used' => $used,
            'remaining' => max(0, $limit - $used),
            'percent' => $limit > 0 ? round(($used / $limit) * 100) : 0,
        ];
    }
}
