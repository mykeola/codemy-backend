<?php

namespace App\Modules\Community\Services;

use App\Modules\Community\Models\ForumMessage;
use App\Modules\Course\Models\Course;
use App\Models\User; // Student/User model
use App\Modules\Course\Services\CourseAccessService;
use Exception;

class ForumService
{
    protected $accessService;

    public function __construct(CourseAccessService $accessService)
    {
        $this->accessService = $accessService;
    }

    protected function findCourse($identifier)
    {
        return Course::where(function($query) use ($identifier) {
            if (is_numeric($identifier)) {
                $query->where('id', $identifier);
            } else {
                $query->where('slug', $identifier);
            }
        })->firstOrFail();
    }

    public function getMessages($courseId, $perPage = 50)
    {
        $course = $this->findCourse($courseId);

        // Fetch Newest First
        // We load BOTH 'student' and 'lecturer' relationships. 
        // The ForumMessage model will merge them into a single 'user' attribute.
        $paginator = ForumMessage::where('course_id', $course->id)
            ->with(['student:id,name,email,avatar', 'lecturer:id,name,email,avatar']) 
            ->orderBy('created_at', 'desc') 
            ->paginate($perPage); 

        // Reverse the visible items so they display chronologically (Old -> New)
        $paginator->setCollection($paginator->getCollection()->reverse()->values());

        return $paginator; 
    }

    /**
     * @param mixed $user - Can be instance of User (Student) or Lecturer
     */
    public function postMessage($user, $courseId, $content, $file = null)
    {
        $course = $this->findCourse($courseId);
        $senderType = 'student'; // Default

        // 1. Check if the sender is a Lecturer
        if ($user instanceof \App\Modules\Lecturer\Models\Lecturer) {
            $senderType = 'lecturer';
             // Lecturer Authorization: Must be the owner
            if ($course->lecturer_id !== $user->id) {
                 throw new Exception("You are not the instructor of this course.");
            }
        } 
        // 2. Check if the sender is a Student (User)
        elseif ($user instanceof \App\Models\User) {
             $senderType = 'student';
             // Student Authorization: Must be enrolled (or owner fallback)
             if (!$this->accessService->canAccess($user, $course)) {
                 if ($course->lecturer_id !== $user->id) { 
                      throw new Exception("You must be enrolled to post in this forum.");
                 }
             }
        } 
        else {
             // Fallback/Safety
             throw new Exception("Invalid user type.");
        }

        $attachmentUrl = null;
        $attachmentType = null;

        if ($file) {
            $path = $file->store('forum_attachments', 'public');
            $attachmentUrl = asset('storage/' . $path);
            
            // Determine type
            $mime = $file->getMimeType();
            $clientMime = $file->getClientMimeType();

            if (str_starts_with($mime, 'image/') || str_starts_with($clientMime, 'image/')) {
                $attachmentType = 'image';
            } elseif (
                str_starts_with($mime, 'audio/') || 
                str_starts_with($clientMime, 'audio/') || 
                $file->getClientOriginalExtension() === 'webm'
            ) {
                 $attachmentType = 'audio';
            } elseif (str_starts_with($mime, 'video/') || str_starts_with($clientMime, 'video/')) {
                $attachmentType = 'video';
            } else {
                $attachmentType = 'file';
            }
        }

        return ForumMessage::create([
            'course_id' => $course->id,
            'user_id' => $user->id,
            'sender_type' => $senderType,
            'content' => $content ?? '', 
            'attachment_url' => $attachmentUrl,
            'attachment_type' => $attachmentType
        ]);
    }
}
