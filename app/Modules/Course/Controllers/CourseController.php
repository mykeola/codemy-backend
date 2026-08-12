<?php

namespace App\Modules\Course\Controllers;

use App\Modules\Admin\Models\Admin; 
use App\Http\Controllers\Controller;
use App\Modules\Lecturer\Models\Lecturer; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Modules\Payment\Services\PaystackService; 
use App\Modules\Course\Resources\CourseResource;
use App\Modules\Course\Services\CourseService;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;

class CourseController extends Controller
{
    private CourseService $courseService;

    public function __construct(CourseService $courseService)
    {
        $this->courseService = $courseService;
    }

    public function index()
    {
        $courses = $this->courseService->getPublishedCourses();
        return CourseResource::collection($courses);
    }

    public function featured()
    {
        $courses = $this->courseService->getFeaturedCourses();
        return CourseResource::collection($courses);
    }

    public function store(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $isAdmin = $user instanceof Admin;
        $isLecturer = $user instanceof Lecturer;

        if (!$isAdmin && !$isLecturer) {
            abort(403, 'Unauthorized.');
        }

        if ($isLecturer && !$user->is_verified) {
            return response()->json(['message' => 'Your account is pending verification. Please wait for Admin approval.'], 403);
        }

        if ($isAdmin) {
            $request->validate(['lecturer_id' => 'required|exists:lecturers,id']);
            $lecturerId = $request->lecturer_id;
        } else {
            $lecturerId = $user->id;
        }
        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'nullable|numeric',
            'is_free_tier' => 'boolean',
            'is_premium' => 'boolean',
            'is_featured' => 'boolean',
            'thumbnail' => 'nullable|image|max:2048',
        ]);

        $course = $this->courseService->createCourse($validated, $lecturerId, $request->file('thumbnail'));

        return response()->json([
            'message' => 'Course created successfully',
            'course' => $course
        ], 201);
    }

    public function show($identifier)
    {
        $user = Auth::guard('sanctum')->user();
        $course = $this->courseService->getCourseDetails($identifier);

        if (!$course->is_published && (!$user || $user->id !== $course->lecturer_id)) {
            abort(404);
        }

        $hasAccess = false;
        $isStudentModel = $user instanceof \App\Models\User;

        if ($user instanceof Admin) {
            $hasAccess = true;
        } elseif ($user instanceof Lecturer && $user->id === $course->lecturer_id) {
            $hasAccess = true;
        } elseif ($isStudentModel) {
            if ($user->purchasedCourses()->where('course_id', $course->id)->exists() || 
                ($user->is_subscriber && $user->subscription_expires_at && $user->subscription_expires_at->isFuture() && !$course->is_premium) || 
                $course->is_free_tier) {
                $hasAccess = true;
            }
        }
        
        $course->access_granted = $hasAccess;

        if ($hasAccess) {
             $course->lessons->each(function($lesson) {
                if ($lesson->video_url && !str_starts_with($lesson->video_url, 'http')) {
                    $lesson->video_url = URL::temporarySignedRoute(
                        'courses.lessons.stream', 
                        now()->addMinutes(180),
                        ['lesson' => $lesson->id]
                    );
                }
            });
            return new CourseResource($course);
        }

        $course->lessons->makeHidden(['video_url', 'materials']); 
        $course->lessons->each(function($lesson) {
            if ($lesson->is_preview) {
                $lesson->makeVisible(['video_url', 'materials']);
            }
        });

        return new CourseResource($course);
    }    

    public function getLecturersList()
    {
        return response()->json($this->courseService->getLecturerList());
    }

    public function buy($identifier, PaystackService $paystack)
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $course = $this->courseService->findCourse($identifier, true);

        if ($course->is_free_tier || $course->price == 0) {
            return response()->json(['message' => 'This course is free.'], 400);
        }

        $existing = $this->courseService->findActivePendingTransaction($user->id, $course->id);

        if ($existing) {
            return response()->json([
                'message' => 'Payment already in progress.',
                'reference' => $existing->reference
            ], 409);
        }

        try {
            $paymentData = $this->courseService->initializePurchase($course, $user, $paystack);

            return response()->json([
                'message' => 'Payment initialized',
                'authorization_url' => $paymentData['authorization_url'],
                'access_code' => $paymentData['access_code'],
                'reference' => $paymentData['reference']
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $course = $this->courseService->findCourse($id);

        if (!($user instanceof Admin) && $course->lecturer_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'price' => 'sometimes|nullable|numeric',
            'description' => 'sometimes|nullable|string',
            'is_published' => 'boolean',
            'is_free_tier' => 'boolean',
            'is_premium' => 'boolean',
            'is_featured' => 'boolean',
            'thumbnail' => 'nullable|image|max:2048', 
        ]);

        $course = $this->courseService->updateCourse($course, $validated, $request->file('thumbnail'));

        return response()->json(['message' => 'Course updated successfully', 'course' => $course]);
    }

    public function destroy(Request $request, $id)
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $course = $this->courseService->findCourse($id);

        Log::info('DELETE ATTEMPT', [
            'user_id' => $user->id,
            'user_class' => get_class($user),
            'is_admin_check' => ($user instanceof Admin) ? 'YES' : 'NO'
        ]);

        if (!($user instanceof Admin) && $course->lecturer_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $this->courseService->deleteCourse($course, $request->input('reason'));

        return response()->json(['message' => 'Course and all contents deleted successfully']);
    }

    public function myCourses()
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) return response()->json(['message' => 'Unauthenticated'], 401);

        $courses = $this->courseService->getCoursesByLecturer($user->id);
        return response()->json(['data' => $courses], 200);
    }

    public function myCourseDetails($id)
    {
        try {
            $user = Auth::guard('sanctum')->user();
            if (!$user) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }

            $course = $this->courseService->getCourseForLecturerDetails($id);

            if ($course->lecturer_id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            return response()->json(['data' => $course], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Course not found'], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Server Error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function storeReview(Request $request, $id)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:1000',
        ]);

        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
        
        $course = $this->courseService->findCourse($id);

        $hasAccess = false;
        
        if ($user instanceof \App\Models\User) {
            if ($user->purchasedCourses()->where('course_id', $course->id)->exists() || 
                ($user->is_subscriber && $user->subscription_expires_at && $user->subscription_expires_at->isFuture()) || 
                $course->is_free_tier) {
                $hasAccess = true;
            }
        } elseif (($user instanceof Admin) || ($user instanceof Lecturer && $course->lecturer_id === $user->id)) {
            $hasAccess = true;
        }

        if (!$hasAccess) {
             return response()->json(['message' => 'You must have access to the course to leave a review.'], 403);
        }

        $this->courseService->createOrUpdateReview($course->id, $user->id, $request->rating, $request->comment);

        return response()->json(['message' => 'Review submitted successfully']);
    }
}