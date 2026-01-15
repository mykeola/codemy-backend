<?php

namespace App\Modules\Earning\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Modules\Earning\Models\Earning;

class LecturerEarningController extends Controller
{
    public function index()
    {
        // $lecturerId = Auth::id();
        $user = Auth::user();

        if (! $user instanceof \App\Modules\Lecturer\Models\Lecturer) {
            return response()->json([
                'message' => 'Unauthorized. Lecturer account required.'
            ], 403);
        }

        $lecturerId = $user->id;

        // 1. Calculate Totals
        $balance = Earning::where('lecturer_id', $lecturerId)
            ->where('status', ['paid', 'sr-paid', 'se-paid'])
            ->sum('amount');

        $totalLifetime = Earning::where('lecturer_id', $lecturerId)
            ->sum('amount');

        // 2. Get History (Recent 10)
        $history = Earning::where('lecturer_id', $lecturerId)
            ->with(['earnable', 'payer:id,name,avatar']) // Load Course/Product & Student info
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'balance' => $balance,
            'total_lifetime' => $totalLifetime,
            'history' => $history
        ]);
    }
}