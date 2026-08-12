<?php

namespace App\Modules\Lecturer\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Lecturer\Models\Lecturer; // Ensure this imports your model correctly
use App\Modules\Course\Models\Course;
use Illuminate\Support\Facades\DB;

class LecturerPublicController extends Controller
{
    public function index()
    {
        $lecturers = Lecturer::where('is_verified', true)
            ->select('id', 'name', 'bio', 'avatar', 'social_links', 'location')
            ->latest()
            ->get();

        return response()->json($lecturers);
    }

    public function show($slug)
    {
        // 1. EXTRACT ID FROM SLUG
        // logic: split string by '-', take the last part.
        // Example: "michael-nyamatsa-25" -> ID is 25
        $parts = explode('-', $slug);
        $id = end($parts);

        // Validation: Ensure ID is numeric, otherwise 404
        if (!is_numeric($id)) {
            abort(404, 'Instructor not found');
        }

        // 2. Fetch Lecturer Details
        $lecturer = Lecturer::select(
            'id', 
            'name', 
            'bio', 
            'avatar',
            'created_at',
            'phone',            // <--- Added
            'social_links',     // <--- Added
            'publications',     // <--- Added
            'certifications',
            'profile_image_url', 
            )
            ->findOrFail($id);

        // 3. Fetch Active Courses
        $courses = Course::where('lecturer_id', $id)
            ->where('is_published', true) // Assuming you have a published flag
            ->withCount(['lessons', 'students']) // Assuming you have a 'students' relationship or use the table join method
            ->get();

        // 4. Calculate Public Stats
        $totalStudents = DB::table('course_user')
            ->join('courses', 'course_user.course_id', '=', 'courses.id')
            ->where('courses.lecturer_id', $id)
            ->count();

        // (Optional) Calculate Average Rating if you have reviews
        $avgRating = 4.8; 

        return response()->json([
            'lecturer' => $lecturer,
            'courses' => $courses,
            'stats' => [
                'total_students' => $totalStudents,
                'total_courses' => $courses->count(),
                'avg_rating' => $avgRating,
                'joined_at' => $lecturer->created_at->format('M Y')
            ]
        ]);
    }
}