<?php

namespace App\Modules\Course\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User; // <--- Import the Student (User) Model

class Review extends Model
{
    use HasFactory; 

    protected $guarded = [];

    // ✅ 1. Link to User (The Reviewer)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ✅ 2. Link to Course
    public function course()
    {
        return $this->belongsTo(\App\Modules\Course\Models\Course::class);
    }

}