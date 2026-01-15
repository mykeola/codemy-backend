<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class AdminManagerController extends Controller
{
    // List all admins
    public function index()
    {
        return response()->json(Admin::latest()->get());
    }

    // Create new admin (Super Admin Only)
    public function store(Request $request)
    {
        $currentUser = Auth::guard('sanctum')->user();

        if ($currentUser->role !== 'super_admin') {
            return response()->json(['message' => 'Unauthorized. Super Admin only.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:admins',
            'password' => 'required|min:6',
            'role' => 'in:admin,super_admin'
        ]);

        $admin = Admin::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $request->role ?? 'admin'
        ]);

        return response()->json($admin, 201);
    }

    public function update(Request $request, $id)
    {
        $admin = Admin::findOrFail($id);
        
        // Validation
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:admins,email,'.$id, // Ignore current email
            // Password is optional on update
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role // Only Super Admin should trigger this, handled by middleware/frontend check
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $admin->update($data);
        return response()->json($admin);
    }

    public function destroy($id)
    {
        $admin = Admin::findOrFail($id);
        
        // Prevent deleting yourself
        if ($admin->id === Auth::id()) {
            return response()->json(['message' => 'Cannot delete yourself'], 400);
        }

        $admin->delete();
        return response()->json(['message' => 'Admin deleted']);
    }
}