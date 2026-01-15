<?php

namespace App\Modules\Course\Services;

use App\Modules\Course\Models\Course;
use App\Modules\Student\Models\User; // Assuming User is your Student model
use Carbon\Carbon;

class CourseAccessService
{
    /**
     * Determine if a user can access a specific course.
     */
    public function canAccess(User $user, Course $course): bool
    {
        // Rule 1: Is the user the Creator/Lecturer? (Optional, if you want lecturers to see own courses)
        // if ($course->lecturer_id === $user->id) return true;

        // Rule 2: Did they buy this specific course directly? (Paid Course)
        // Check the pivot table (we need to implement this relationship later)
        if ($user->purchasedCourses()->where('course_id', $course->id)->exists()) {
            return true;
        }

        // Rule 3: Is the user a Subscriber?
        if ($user->is_subscriber && $user->subscription_expires_at > Carbon::now()) {
            // Subscribers get access UNLESS it's a strictly "Paid Only" course
            // If price is NULL, it's part of the subscription. 
            // If price is SET, it might be a "Premium" course not in the bundle.
            if ($course->price === null) {
                return true;
            }
        }

        // Rule 4: Is it a Free Tier course?
        if ($course->is_free_tier) {
            // TODO: check if they have exceeded their 10 course limit
            return true;
        }

        return false;
    }
}