<?php

namespace App\Modules\Course\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Database\Factories\CourseFactory;
use App\Modules\Lecturer\Models\Lecturer;
use App\Models\User; // <--- Import the Student (User) Model
use App\Modules\Course\Models\Review;
use App\Modules\Course\Models\Lesson;

class Course extends Model
{
    use HasFactory, SoftDeletes; 

    protected $guarded = [];

    protected $casts = [
        'is_published' => 'boolean',
        'is_free_tier' => 'boolean',
        'is_featured'  => 'boolean',
        'is_premium'   => 'boolean',
        'price' => 'decimal:2'
    ];

    // REQUIRED: Tell Laravel where the factory is (since this model is in a custom folder)
    protected static function newFactory()
    {
        return CourseFactory::new();
    }

    // FIXED RELATIONSHIP: A course belongs to a User (who is a lecturer)
    public function lecturer()
    {
        // We point to the User model, not the deleted Lecturer model
        // return $this->belongsTo(\App\Models\User::class, 'lecturer_id');
        return $this->belongsTo(Lecturer::class, 'lecturer_id');

    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('position');
    }

    // ✅ THIS IS THE MISSING METHOD
    public function students()
    {
        // This assumes you have a pivot table named 'course_user' 
        // that connects courses to students.
        return $this->belongsToMany(User::class, 'course_user', 'course_id', 'user_id')
                    ->withTimestamps();
    }

    public function reviews()
{
    return $this->hasMany(Review::class);
}
}