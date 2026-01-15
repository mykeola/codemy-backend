<?php
namespace App\Modules\Quiz\Models;

use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    protected $guarded = [];
}


// namespace App\Modules\Quiz\Models;

// use Illuminate\Database\Eloquent\Model;
// use App\Models\User; // Ensure this imports your Student/User model correctly
// use App\Modules\Quiz\Models\Assignment;

// class QuizAttempt extends Model
// {
//     protected $guarded = [];

//     // 👇 THIS IS THE MISSING FUNCTION CAUSING THE ERROR
//     public function user()
//     {
//         // This tells Laravel: "This attempt belongs to a User (Student)"
//         return $this->belongsTo(User::class, 'user_id');
//     }

//     public function assignment()
//     {
//         return $this->belongsTo(Assignment::class);
//     }
// }