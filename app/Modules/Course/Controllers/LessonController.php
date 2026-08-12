<?php

namespace App\Modules\Course\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Course\Models\Course;
use App\Modules\Course\Models\Lesson;
use App\Modules\Course\Models\LessonMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class LessonController extends Controller
{
    /**
     * Get a single lesson (for editing).
     */
    public function show($courseId, $lessonId)
    {
        $lesson = Lesson::with('materials')->where('course_id', $courseId)->findOrFail($lessonId);

        // Security: Ensure the requester is the owner
        if ($lesson->course->lecturer_id !== Auth::guard('sanctum')->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(['data' => $lesson]);
    }

    /**
     * Store a new lesson.
     */
    public function store(Request $request, $courseId)
    {
        $course = Course::findOrFail($courseId);
        
        // Security
        if ($course->lecturer_id !== Auth::guard('sanctum')->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'video' => 'nullable|file|mimes:mp4,mov,avi,webm,mkv|max:102400', 
            'video_url' => 'nullable|string', // Support direct links (YouTube, etc)
            'duration_minutes' => 'nullable|integer',
            'is_preview' => 'boolean',
            'materials' => 'nullable|array',
            'materials.*' => 'file|max:51200', // max 50MB per file
        ]);

        $videoPath = null;

        if ($request->hasFile('video')) {
            // 🔒 Private Storage: Use 'local' disk so it's not accessible via /storage/
            $path = $request->file('video')->store('course_videos', 'local');
            $videoPath = $path; // Store only the path, not the public URL
        } elseif (!empty($validated['video_url'])) {
            $videoPath = $validated['video_url'];
        }

        $lesson = $course->lessons()->create([
            'title' => $validated['title'],
            'content' => $validated['content'] ?? null,
            'video_url' => $videoPath,
            'duration_minutes' => $validated['duration_minutes'] ?? 0,
            'is_preview' => $request->boolean('is_preview'),
            'position' => $course->lessons()->count() + 1,
        ]);

        // 🚀 NEW: Process Materials
        if ($request->hasFile('materials')) {
            foreach ($request->file('materials') as $file) {
                $path = $file->store('course_materials', 'public');
                $lesson->materials()->create([
                    'title' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_type' => $file->getClientOriginalExtension(),
                ]);
            }
        }

        return response()->json([
            'message' => 'Lesson added successfully',
            'lesson' => $lesson->load('materials')
        ], 201);
    }

    /**
     * Update an existing lesson.
     */
    public function update(Request $request, $courseId, $lessonId)
    {
        // 1. Find Lesson & Check Ownership
        $lesson = Lesson::where('course_id', $courseId)->findOrFail($lessonId);

        if ($lesson->course->lecturer_id !== Auth::guard('sanctum')->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // 2. Validate
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'content' => 'nullable|string',
            'video' => 'nullable|file|mimes:mp4,mov,avi,webm,mkv|max:102400', 
            'video_url' => 'nullable|string', 
            'duration_minutes' => 'nullable|integer',
            'is_preview' => 'boolean',
            'materials' => 'nullable|array',
            'materials.*' => 'file|max:51200',
        ]);

        // 3. Handle Video Replacement
        if ($request->hasFile('video')) {
            // A. Clean up OLD video if it exists (check if it was a file path)
            if ($lesson->video_url && !str_starts_with($lesson->video_url, 'http')) {
                 Storage::disk('local')->delete($lesson->video_url);
            }

            // B. Upload NEW video to PRIVATE storage
            $path = $request->file('video')->store('course_videos', 'local');
            $validated['video_url'] = $path; // Store path only
            
        } elseif (!empty($validated['video_url'])) {
            $validated['video_url'] = $validated['video_url'];
        }

        // 4. Handle NEW materials (The "Additive" logic)
        if ($request->hasFile('materials')) {
            foreach ($request->file('materials') as $file) {
                $path = $file->store('course_materials', 'public');
                $lesson->materials()->create([
                    'title' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_type' => $file->getClientOriginalExtension(),
                ]);
            }
        }

        // 4. Update Database (remove 'video' file object from array)
        unset($validated['video']);
        unset($validated['materials']);
        
        $lesson->update($validated);

        return response()->json([
            'message' => 'Lesson updated successfully',
            'lesson' => $lesson->load('materials')
        ]);
    }

    /**
     * Delete a lesson.
     */
    public function destroy($courseId, $lessonId)
    {
        $lesson = Lesson::where('course_id', $courseId)->findOrFail($lessonId);

        if ($lesson->course->lecturer_id !== Auth::guard('sanctum')->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // 🚀 Cleanup Materials Files
        foreach ($lesson->materials as $material) {
            Storage::disk('public')->delete($material->file_path);
        }

        // Optional: Delete video file from storage to save space
        if ($lesson->video_url && str_contains($lesson->video_url, 'course_videos')) {
            $oldPath = str_replace(asset('storage/'), '', $lesson->video_url);
            Storage::disk('public')->delete($oldPath);
        }

        $lesson->delete();

        return response()->json(['message' => 'Lesson deleted successfully']);
    }

    /**
     * 🚀 NEW: Delete a single material (for the editor UI)
     */
    public function deleteMaterial($courseId, $lessonId, $materialId)
    {
        $material = LessonMaterial::where('lesson_id', $lessonId)->findOrFail($materialId);
        
        // Ownership check
        if ($material->lesson->course->lecturer_id !== Auth::guard('sanctum')->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        Storage::disk('public')->delete($material->file_path);
        $material->delete();

        return response()->json(['message' => 'Material removed']);
    }

    /**
 * Force download a lesson material.
 */
public function downloadMaterial($materialId)
{
    $material = LessonMaterial::findOrFail($materialId);

    // 🔒 Security: Check if student is enrolled in the parent course
    // (Reuse your existing enrollment check logic here)

    $path = storage_path('app/public/' . $material->file_path);

    if (!file_exists($path)) {
        abort(404, "File not found on server.");
    }

    // 🚀 This forces the browser to download the file with its original name
    return response()->download($path, $material->title);
}

    public function streamVideo(Request $request, $lessonId)
    {
        // 🔒 The 'signed' middleware has already verified this request is valid and authorized.
        // We don't need to re-check Auth::user() or permissions because the link
        // was generated strictly for an authorized user in CourseController@show.

        $lesson = Lesson::findOrFail($lessonId);

        if (!$lesson->video_url) abort(404, 'No video available');

    // Handle External URLs
    if (str_starts_with($lesson->video_url, 'http')) {
        return redirect($lesson->video_url);
    }

    // Handle Local File
    $path = storage_path('app/private/' . $lesson->video_url); 
    
    if (!file_exists($path)) {
        // Check public storage
        $path = storage_path('app/public/' . $lesson->video_url); 
    }

    if (!file_exists($path)) {
        // Final fallback to root storage/app
        $path = storage_path('app/' . $lesson->video_url); 
    }

    if (!file_exists($path)) abort(404, 'File not found: ' . $lesson->video_url);

    return response()->file($path);
}
}