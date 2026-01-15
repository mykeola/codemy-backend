<?php

namespace App\Modules\LiveClass\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\LiveClass\Models\LiveClass;
use App\Modules\Admin\Models\Admin; // Import Admin model
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class LiveClassController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string',
            'google_meet_url' => 'required|url',
            'start_time' => 'required|date',
        ]);

        // Default status is 'scheduled' from migration
        $liveClass = LiveClass::create($validated);
        return response()->json($liveClass, 201);
    }

    public function destroy($id)
    {
        $liveClass = LiveClass::findOrFail($id);
        $liveClass->delete();
        return response()->json(['message' => 'Class deleted']);
    }

    public function index(Request $request)
    {
        // $now = Carbon::now('Africa/Lagos');
        $now = Carbon::now(config('app.timezone')); 
        $classes = LiveClass::orderBy('start_time', 'desc')->get(); // Newest first for Admin
        $user = $request->user('sanctum');
        
        // Check if Admin
        $isAdmin = $user && ($user instanceof Admin || $user->role === 'admin');

        // Check subscription (Existing logic)
        $isSubscriber = $user && isset($user->is_subscriber) && $user->is_subscriber && 
                        (!$user->subscription_expires_at || Carbon::parse($user->subscription_expires_at)->isFuture());

        $data = $classes->map(function ($class) use ($isSubscriber, $isAdmin, $now) {
            $startTime = Carbon::parse($class->start_time, 'Africa/Lagos');
            $isPastStart = $now->greaterThanOrEqualTo($startTime);
            $isEnded = $class->status === 'ended' || $now->greaterThan($startTime->copy()->addHours(3));

            $displayStatus = $class->status;
            if ($displayStatus !== 'ended') {
                if ($isEnded) $displayStatus = 'ended';
                elseif ($isPastStart) $displayStatus = 'live';
            }

            // LINK VISIBILITY LOGIC:
            // 1. Admin? ALWAYS show link.
            // 2. Subscriber? Show if live.
            $showLink = $isAdmin || ($isSubscriber && ($isPastStart || $displayStatus === 'live') && !$isEnded);

            return [
                'id' => $class->id,
                'title' => $class->title,
                'description' => $class->description,
                'start_time' => $class->start_time,
                'status' => $displayStatus,
                'meet_link' => $showLink ? $class->google_meet_url : null,
            ];
        });

        return response()->json($data);
    }
}