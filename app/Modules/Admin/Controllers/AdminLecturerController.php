<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Lecturer\Models\Lecturer;
use Illuminate\Http\Request;

class AdminLecturerController extends Controller
{
    // List all lecturers (with filters)
    public function index(Request $request)
    {
        $query = Lecturer::query();

        // Filter: ?status=pending
        if ($request->status === 'pending') {
            $query->where('is_verified', false);
        }

        $lecturers = $query->orderBy('created_at', 'desc')->paginate(10);

        return response()->json($lecturers);
    }

    // Verify (Approve) a Lecturer
    public function verify($id)
    {
        $lecturer = Lecturer::findOrFail($id);
        $lecturer->update(['is_verified' => true]);

        return response()->json(['message' => "Lecturer {$lecturer->name} approved successfully."]);
    }

    // Ban/Reject (Toggle Status)
    public function toggleStatus($id)
    {
        $lecturer = Lecturer::findOrFail($id);
        // Toggle verification status
        $lecturer->update(['is_verified' => !$lecturer->is_verified]); 

        return response()->json([
            'message' => 'Status updated', 
            'is_verified' => $lecturer->is_verified
        ]);
    }

    // ✅ ADD THIS: Create Lecturer Manually
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:lecturers',
            'password' => 'required|min:6'
        ]);

        $lecturer = Lecturer::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
            'is_verified' => true // Admin-created lecturers are auto-verified
        ]);

        return response()->json($lecturer, 201);
    }

    public function update(Request $request, $id)
    {
        $lecturer = Lecturer::findOrFail($id);
        $request->validate(['name' => 'required', 'email' => 'required|email|unique:lecturers,email,'.$id]);
        
        $data = ['name' => $request->name, 'email' => $request->email];
        if ($request->filled('password')) {
            $data['password'] = \Illuminate\Support\Facades\Hash::make($request->password);
        }
        
        $lecturer->update($data);
        return response()->json($lecturer);
    }

    public function destroy($id)
    {
        Lecturer::findOrFail($id)->delete();
        return response()->json(['message' => 'Lecturer deleted']);
    }
}