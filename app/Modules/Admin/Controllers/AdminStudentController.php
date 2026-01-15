<?php
namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User; // Your Student Model
use Illuminate\Http\Request;

class AdminStudentController extends Controller
{
    public function index()
    {
        // Fetch students (paginate or get all)
        return response()->json(User::latest()->get());
    }

    // Optional: Delete student
    public function destroy($id)
    {
        User::findOrFail($id)->delete();
        return response()->json(['message' => 'Student deleted']);
    }
}