<?php

namespace App\Modules\Community\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;
use App\Modules\Course\Models\Course;

class ForumMessage extends Model
{
    use HasFactory;

    protected $guarded = [];
    
    protected $with = []; // Disable global eagerness, we will handle it manually or via accessor

    protected $appends = ['user']; // Append the 'user' attribute which will hold the author (Student OR Lecturer)

    // Accessor to unify "User" concept for the frontend
    public function getUserAttribute()
    {
        if ($this->sender_type === 'lecturer') {
            return $this->lecturer;
        }
        return $this->student; // The 'user' relationship
    }

    // Changed standard relationship name to 'student' to avoid confusion, 
    // but keeping the foreignKey as 'user_id'
    public function student()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function lecturer()
    {
        return $this->belongsTo(\App\Modules\Lecturer\Models\Lecturer::class, 'user_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
