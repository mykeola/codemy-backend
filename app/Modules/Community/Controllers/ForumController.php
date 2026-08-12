<?php

namespace App\Modules\Community\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Modules\Community\Services\ForumService;
use Illuminate\Support\Facades\Auth;

class ForumController extends Controller
{
    protected $service;

    public function __construct(ForumService $service)
    {
        $this->service = $service;
    }

    public function index($courseId)
    {
        $messages = $this->service->getMessages($courseId);
        
        return response()->json([
            'status' => 'success',
            'data' => $messages
        ]);
    }

    public function store(Request $request, $courseId)
    {
        $request->validate([
            'content' => 'nullable|string|max:1000',
            'file'    => 'nullable|max:10240' // Max 10MB (Removed strict 'file' check for Blobs)
        ]);

        // Ensure at least one is present
        if (!$request->content && !$request->hasFile('file')) {
            return response()->json(['message' => 'Message or file is required'], 422);
        }

        // DEBUG LOGGING
        \Illuminate\Support\Facades\Log::info('Forum Post Attempt', [
            'has_file' => $request->hasFile('file'),
            'file_valid' => $request->hasFile('file') ? $request->file('file')->isValid() : false,
            'mime' => $request->hasFile('file') ? $request->file('file')->getMimeType() : 'N/A',
            'error' => $request->hasFile('file') ? $request->file('file')->getError() : 'N/A', 
            'content_length' => strlen($request->input('content') ?? '')
        ]);

        $user = Auth::user();

        try {
            $message = $this->service->postMessage(
                $user, 
                $courseId, 
                $request->input('content'), 
                $request->file('file')
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Message posted',
                'data' => $message->load(['student:id,name,avatar', 'lecturer:id,name,avatar'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 403);
        }
    }
}
