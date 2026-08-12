<?php
namespace App\Modules\Quiz\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Modules\Quiz\Models\Assignment;

class QuizAttempt extends Model
{
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignment()
    {
        return $this->belongsTo(Assignment::class);
    }
}