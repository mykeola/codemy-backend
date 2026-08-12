<?php

namespace App\Modules\Course\Services;

use App\Modules\Course\Models\Course;
use App\Modules\Lecturer\Models\Lecturer;
use App\Modules\Course\Models\Review;
use App\Modules\Subscription\Models\Transaction;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Exception;

class CourseService
{
    public function getPublishedCourses()
    {
        return Course::with('lecturer')
            ->withCount(['lessons', 'students'])
            ->where('is_published', true)
            ->latest()
            ->get();
    }

    public function getFeaturedCourses()
    {
        return Course::with('lecturer')
            ->withCount(['lessons', 'students'])
            ->where('is_published', true)
            ->where('is_featured', true)
            ->latest()
            ->limit(6)
            ->get();
    }

    public function createCourse(array $data, $lecturerId, $thumbnailObject = null)
    {
        $thumbnailPath = null;
        if ($thumbnailObject) {
            $path = $thumbnailObject->store('thumbnails', 'public');
            $thumbnailPath = asset('storage/' . $path);
        }

        return Course::create([
            'title' => $data['title'],
            'slug' => Str::slug($data['title']) . '-' . Str::uuid(),
            'description' => $data['description'] ?? null,
            'price' => $data['price'] ?? null,
            'is_free_tier' => $data['is_free_tier'] ?? false,
            'is_premium' => $data['is_premium'] ?? false,
            'is_featured' => $data['is_featured'] ?? false,
            'lecturer_id' => $lecturerId,
            'thumbnail_url' => $thumbnailPath,
            'is_published' => false
        ]);
    }

    public function findCourse($identifier, $publishedOnly = false)
    {
        $query = Course::query();
        
        if ($publishedOnly) {
            $query->where('is_published', true);
        }

        if (is_numeric($identifier)) {
            $query->where('id', $identifier);
        } else {
            $query->where('slug', $identifier);
        }

        return $query->firstOrFail();
    }

    public function getCourseDetails($identifier)
    {
        $query = Course::with(['lessons.materials', 'lessons.quiz', 'lecturer', 'reviews.user'])
            ->withCount('students')
            ->withAvg('reviews', 'rating');

        if (is_numeric($identifier)) {
            $course = $query->where('id', $identifier)->firstOrFail();
        } else {
            $course = $query->where('slug', $identifier)->firstOrFail();
        }

        $totalMinutes = $course->lessons->sum('duration_minutes');
        $course->total_hours = round($totalMinutes / 60, 1);
        $course->average_rating = $course->reviews_avg_rating ? round((float)$course->reviews_avg_rating, 1) : 0;
        $course->rating_count = $course->reviews->count();

        return $course;
    }

    public function getLecturerList()
    {
        return Lecturer::select('id', 'name', 'email', 'avatar', 'bio', 'social_links', 'phone')
            ->orderBy('name')
            ->get();
    }

    public function findActivePendingTransaction($userId, $courseId)
    {
        return Transaction::where([
            'user_id' => $userId,
            'course_id' => $courseId,
            'status' => 'pending'
        ])->first();
    }

    public function initializePurchase($course, $user, $paystack)
    {
        $reference = 'CRS-' . strtoupper(bin2hex(random_bytes(5))); 

        DB::beginTransaction();
        try {
            Transaction::create([
                'user_id'   => $user->id,
                'course_id' => $course->id,
                'amount'    => $course->price,
                'reference' => $reference,
                'type'      => 'individual_purchase', 
                'status'    => 'pending'
            ]);

            $paymentData = $paystack->initializeTransaction(
                $user->email, 
                $course->price, 
                [
                    'course_id' => $course->id, 
                    'type' => 'individual_purchase',
                    'user_id' => $user->id, 
                    'reference' => $reference
                ]
            );

            DB::commit();
            return $paymentData;
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updateCourse($course, array $data, $thumbnailObject = null)
    {
        if (isset($data['is_free_tier']) && $data['is_free_tier']) {
            $data['price'] = 0;
        }

        if ($thumbnailObject) {
            $path = $thumbnailObject->store('thumbnails', 'public');
            $data['thumbnail_url'] = asset('storage/' . $path);
        }

        unset($data['thumbnail']);
        $course->update($data);
        return $course;
    }

    public function deleteCourse($course, $reason = null)
    {
        if ($reason) {
            $course->update(['deletion_reason' => $reason]);
        }
        return $course->delete();
    }

    public function getCoursesByLecturer($lecturerId)
    {
        return Course::where('lecturer_id', $lecturerId)
            ->withCount('students')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getCourseForLecturerDetails($identifier)
    {
        $query = Course::where(function($q) use ($identifier) {
            if (is_numeric($identifier)) {
                $q->where('id', $identifier);
            } else {
                $q->where('slug', $identifier);
            }
        })->with(['lessons', 'lecturer']);

        return $query->firstOrFail();
    }

    public function createOrUpdateReview($courseId, $userId, $rating, $comment)
    {
        return Review::updateOrCreate(
            ['user_id' => $userId, 'course_id' => $courseId],
            ['rating' => $rating, 'comment' => $comment]
        );
    }
}
