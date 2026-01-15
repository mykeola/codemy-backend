<?php

namespace App\Modules\Course\Controllers;

use App\Modules\Admin\Models\Admin; 
use App\Http\Controllers\Controller;
use App\Modules\Course\Models\Course;
use App\Modules\Lecturer\Models\Lecturer; 
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use App\Modules\Payment\Services\PaystackService; 
use App\Modules\Course\Models\Review;
use App\Modules\Subscription\Models\Transaction;

class CourseController extends Controller
{
    public function index()
    {
        // ✅ UPDATE: Fetch Counts for Lesson & Students
        $courses = Course::with('lecturer')
            ->withCount(['lessons', 'students']) // Adds 'lessons_count' & 'students_count'
            ->where('is_published', true)
            ->latest()
            ->get();

        return response()->json([
            'data' => $courses
        ], 200);
    }

    public function store(Request $request)
    {

        // 1. Get the Logged-in Lecturer's ID
        // $lecturerId = Auth::guard('sanctum')->id();
        $user = Auth::guard('sanctum')->user();
        
        // 1. Check Identity: Admin or Lecturer?
        $isAdmin = $user instanceof Admin;
        $lecturerId = null;

        if ($isAdmin) {
            // ADMIN LOGIC: Must select a lecturer
            $request->validate([
                'lecturer_id' => 'required|exists:lecturers,id', // Ensure lecturer exists in DB
            ]);
            $lecturerId = $request->lecturer_id;
        } else {
            // LECTURER LOGIC: Assign to self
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

        $thumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('thumbnails', 'public');
            $thumbnailPath = asset('storage/' . $path);
        }

        $course = Course::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . uniqid(),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'] ?? null,
            'is_free_tier' => $request->boolean('is_free_tier'),
            'is_premium' => $request->boolean('is_premium'),
            'is_featured' => $request->boolean('is_featured'),
            'lecturer_id' => $lecturerId,
            'thumbnail_url' => $thumbnailPath,
            'is_published' => false
        ]);

        return response()->json([
            'message' => 'Course created successfully',
            'course' => $course
        ], 201);
    }

    /**
     * Show course details.
     * Enforces the 3-Tier Access System.
     */

    public function show($identifier)
    {
        $user = Auth::guard('sanctum')->user();

        $query = Course::with(['lessons.materials', 'lecturer', 'reviews.user'])
            ->withCount('students')
            ->withAvg('reviews', 'rating');

        // --- SMART FIND (ID or Slug) ---
        if (is_numeric($identifier)) {
            $course = $query->where('id', $identifier)->firstOrFail();
        } else {
            $course = $query->where('slug', $identifier)->firstOrFail();
        }

        // Calculate Total Hours
        $totalMinutes = $course->lessons->sum('duration_minutes');
        $course->total_hours = round($totalMinutes / 60, 1);
        
        $course->average_rating = round($course->reviews_avg_rating, 1) ?? 0;
        $course->rating_count = $course->reviews->count();

        // 3. 🔒 SECURITY: Handle Drafts
        if (!$course->is_published) {
            if (!$user || $user->id !== $course->lecturer_id) {
                abort(404);
            }
        }

        // 4. Check Access Rights
        $hasAccess = false;
        $reason = "Access Denied";

        $userId = $user ? (int)$user->id : 'Guest';
        $lecturerId = (int)$course->lecturer_id;

        // CHECK A: Owner Override
        $isLecturerModel = $user instanceof \App\Modules\Lecturer\Models\Lecturer;

        if ($user && $isLecturerModel && $userId === $lecturerId) {
            $hasAccess = true;
            $reason = "GRANTED: Course Owner";
        }
        
        // CHECK B: Existing Enrollment (The ONLY source of truth for access)
        elseif ($user && method_exists($user, 'purchasedCourses') && $user->purchasedCourses()->where('course_id', $course->id)->exists()) {
            $hasAccess = true;
            $reason = "GRANTED: Found purchase record in DB";
        }

        // NOTE: We REMOVED the auto-enroll logic for Free Tier/Subscribers here.
        // If they are eligible but not enrolled, $hasAccess remains FALSE.
        // The Frontend "Enroll" button will handle the DB write via StudentCourseController.

        // --- RETURNED DATA ---

        if ($hasAccess) {
            return response()->json([
                'data' => $course,
                'access_granted' => true,
                'debug_reason' => $reason
            ]);
        }

        // Restricted Access: Hide video URLs
        $course->lessons->makeHidden(['video_url', 'materials']); 
        
        // Exception: Show preview videos
        $course->lessons->each(function($lesson) {
            if ($lesson->is_preview) {
                $lesson->makeVisible(['video_url', 'materials']);
            }
        });

        return response()->json([
            'data' => $course,
            'access_granted' => false, // This forces the frontend to show "Buy" or "Enroll"
            'debug_reason' => $reason
        ], 200);
    }

    // ************************** //

    // CHECK B: Free Tier
    //     elseif ($course->is_free_tier) {
    //         $hasAccess = true;
    //         $reason = "GRANTED: Course is marked as Free Tier in Database";

    //         // --- NEW: AUTO-ENROLL LOGIC ---
    //         // If the user is logged in, save this course to their dashboard automatically.
    //         if ($user && !$isLecturerModel) {
    //             // Check if relationship already exists to prevent duplicates
    //             $alreadyEnrolled = $user->purchasedCourses()
    //                                   ->where('course_id', $course->id)
    //                                   ->exists();

    //             if (!$alreadyEnrolled) {
    //                 $user->purchasedCourses()->attach($course->id, [
    //                     'access_type' => 'enrolled', // Distinct from 'purchased'
    //                     'price_paid' => 0,
    //                     'created_at' => now(), // Critical for sorting
    //                     'updated_at' => now()
    //                 ]);
    //             }
    //         }
    //     }

    //     elseif ($user && method_exists($user, 'hasActiveSubscription') && $user->hasActiveSubscription()) {
    //          // Strict check: Subscriptions only grant access if price is NULL or 0
    //          if ($course->price == 0 || $course->price == null) {
    //              $hasAccess = true;
    //              $reason = "GRANTED: Active Subscription on a Pool Course";

    //              // --- NEW: AUTO-ENROLL LOGIC ---
    //             // If the user is logged in, save this course to their dashboard automatically.
    //             if ($user && !$isLecturerModel) {
    //                 // Check if relationship already exists to prevent duplicates
    //                 $alreadyEnrolled = $user->purchasedCourses()
    //                                     ->where('course_id', $course->id)
    //                                     ->exists();

    //                 if (!$alreadyEnrolled) {
    //                     $user->purchasedCourses()->attach($course->id, [
    //                         'access_type' => 'enrolled', // Distinct from 'purchased'
    //                         'price_paid' => 0,
    //                         'created_at' => now(), // Critical for sorting
    //                         'updated_at' => now()
    //                     ]);
    //                 }
    //             }
    //          }
    //     }

    //     // CHECK D: Individual Purchase
    //     elseif ($user && method_exists($user, 'purchasedCourses') && $user->purchasedCourses()->where('course_id', $course->id)->exists()) {
    //         $hasAccess = true;
    //         $reason = "GRANTED: Found purchase record in 'course_user' database table";
    //     }

    //     // --- RETURNED DATA ---

    //     if ($hasAccess) {
    //         // Full Access: Return everything
    //         return response()->json([
    //             'data' => $course,
    //             'access_granted' => true,
    //             'debug_reason' => $reason // <--- LOOK FOR THIS IN YOUR BROWSER

    //         ]);
    //     }

    //     // Restricted Access: Return 200 but HIDE videos
    //     $course->lessons->makeHidden(['video_url']); 
        
    //     // Exception: SHOW video only if it is a Preview
    //     $course->lessons->each(function($lesson) {
    //         if ($lesson->is_preview) {
    //             $lesson->makeVisible(['video_url']);
    //         }
    //     });

    //     return response()->json([
    //         'data' => $course,
    //         'access_granted' => false,
    //         // 'purchase_url' => route('courses.buy', ['id' => $course->id]) 
    //         'debug_reason' => $reason
    //     ], 200);
    // }
    

    /**
     * ✅ NEW METHOD: Helper for Admin Dropdown
     * Returns a simple list of lecturers (ID and Name)
     */
    public function getLecturersList()
    {
        // Security: Optional check if user is admin
        // if (!Auth::guard('sanctum')->user() instanceof Admin) abort(403);

        $lecturers = Lecturer::select('id', 'name', 'email')->orderBy('name')->get();
        
        return response()->json($lecturers);
    }


    public function buy($id, PaystackService $paystack)
    {
        // --- 1. SMART FIND: Allow finding by ID OR Slug ---
        // We use the same logic we added to your 'show' method
        $course = Course::where('is_published', true)
            ->where(function($query) use ($id) {
                if (is_numeric($id)) {
                    $query->where('id', $id);
                } else {
                    $query->where('slug', $id);
                }
            })
            ->firstOrFail(); // <--- This will now find the course correctly!

        $user = Auth::guard('sanctum')->user();
        $reference = 'CRS-' . strtoupper(bin2hex(random_bytes(5))); // Generate unique Ref

        // --- 2. Security Check ---
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // --- 3. Free Course Check ---
        if ($course->is_free_tier || $course->price == 0) {
            return response()->json(['message' => 'This course is free.'], 400);
        }

        // --- 🚀 THE FIX: Record the transaction BEFORE sending to Paystack ---
        Transaction::create([
            'user_id'   => $user->id,
            'course_id' => $course->id,
            'amount'    => $course->price,
            'reference' => $reference,
            'type'      => 'individual_purchase', // Distinguishes it from 'subscription'
            'status'    => 'pending'
        ]);

        try {
            // --- 4. Initialize Payment ---
            $paymentData = $paystack->initializeTransaction(
                $user->email, 
                $course->price, 
                [
                    'course_id' => $course->id, 
                    'type' => 'individual_purchase',
                    'user_id' => $user->id, // Good practice to include user ID
                    'reference' => $reference
                ]
            );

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
        // 1. SMART FIND (ID or Slug)
        $course = Course::where(function($query) use ($id) {
            if (is_numeric($id)) {
                $query->where('id', $id);
            } else {
                $query->where('slug', $id);
            }
        })->firstOrFail();

        // 2. Security: Ensure the logged-in user is the owner
        // FIXED: Used Sanctum guard explicitly to match your other methods
        if ($course->lecturer_id !== Auth::guard('sanctum')->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'price' => 'sometimes|nullable|numeric', 
            'is_published' => 'boolean',
            'is_free_tier' => 'boolean',
            'thumbnail' => 'nullable|image|max:2048', 
        ]);

        // 3. Logic: If switched to Free Tier, force price to 0 or null
        if (isset($validated['is_free_tier']) && $validated['is_free_tier']) {
            $validated['price'] = 0;
        }

        // 4. Handle Thumbnail Update
        if ($request->hasFile('thumbnail')) {
            // Optional: Delete old thumbnail code here...
            $path = $request->file('thumbnail')->store('thumbnails', 'public');
            $validated['thumbnail_url'] = asset('storage/' . $path);
        }

        // 5. Update Database
        unset($validated['thumbnail']);

        $course->update($validated);

        return response()->json([
            'message' => 'Course updated successfully', 
            'course' => $course
        ]);
    }

    // DELETE Course

    public function destroy(Request $request, $id)
    {
        // 1. SMART FIND (ID or Slug)
        $course = Course::where(function($query) use ($id) {
            if (is_numeric($id)) {
                $query->where('id', $id);
            } else {
                $query->where('slug', $id);
            }
        })->firstOrFail();

        $user = Auth::guard('sanctum')->user();

        // --- 🔍 DEBUGGING START ---
    // Open storage/logs/laravel.log to see the result
    \Illuminate\Support\Facades\Log::info('DELETE ATTEMPT', [
        'user_id' => $user->id,
        'user_class' => get_class($user), // <--- This tells us if it's User or Admin
        'is_admin_check' => ($user instanceof Admin) ? 'YES' : 'NO'
    ]);
    // --- 🔍 DEBUGGING END ---

        $isOwner = $course->lecturer_id === $user->id;

        // Check A: Is this user an Admin? (Check the Class Type)
        $isAdmin = $user instanceof Admin;

        // 2. Security Check
        if (!$isOwner && !$isAdmin) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // 3. Logic: Capture Reason & Soft Delete
        
        // A. Save the reason if provided
        if ($request->filled('reason')) {
            $course->update(['deletion_reason' => $request->input('reason')]);
        }

        // 4. Finally, Soft Delete the Course
        $course->delete(); 

        return response()->json(['message' => 'Course and all contents deleted successfully']);
    }

    /**
     * Get ALL courses (published & drafts) for the logged-in lecturer.
     */
    public function myCourses()
    {
        $user = Auth::guard('sanctum')->user();

        $courses = Course::where('lecturer_id', $user->id)
            ->withCount('students') // Ensure your Course model has 'students' relationship
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $courses], 200);
    }

    /**
     * Get a single course for the Lecturer Editor (Drafts included).
     */
    public function myCourseDetails($id)
    {
        try {
            // 1. Authenticate correctly with Sanctum
            $user = Auth::guard('sanctum')->user();

            if (!$user) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }

            // 2. Smart Find: Search by ID or Slug
            $course = Course::where(function($query) use ($id) {
                if (is_numeric($id)) {
                    $query->where('id', $id);
                } else {
                    $query->where('slug', $id);
                }
            })->with(['lessons', 'lecturer'])->firstOrFail();

            // 3. Security Check: Only the owner can see drafts/edit
            if ($course->lecturer_id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            // 4. Return Data
            return response()->json(['data' => $course], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Course not found'], 404);
        } catch (\Exception $e) {
            // This catches the crash and shows you the specific error line
            return response()->json([
                'message' => 'Server Error',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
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
        
        // 1. Check if course exists
        $course = Course::findOrFail($id);

        // 2. Security: User MUST be enrolled to review
        $isEnrolled = $user->purchasedCourses()->where('course_id', $course->id)->exists();
        
        // Also allow free tier access users to review if they are "attached" to the course
        if (!$isEnrolled) {
             return response()->json(['message' => 'You must be enrolled in the course to leave a review.'], 403);
        }

        // 3. Create or Update Review
        Review::updateOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['rating' => $request->rating, 'comment' => $request->comment]
        );

        return response()->json(['message' => 'Review submitted successfully']);
    }

}