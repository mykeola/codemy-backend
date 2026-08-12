<?php

namespace App\Modules\Course\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory; // <--- ADD THIS
use Database\Factories\LessonFactory; // <--- ADD THIS

class Lesson extends Model
{
    use HasFactory; // <--- ACTIVATE IT

    protected $guarded = [];

    protected $casts = [
        'is_preview' => 'boolean',
        'is_published' => 'boolean',
        'duration_minutes' => 'integer', // <--- ADD THIS LINE
    ];

    // REQUIRED: Tell Laravel where the factory is
    protected static function newFactory()
    {
        return LessonFactory::new();
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function materials()
    {
        return $this->hasMany(LessonMaterial::class);
    }

    public function quiz()
    {
        return $this->hasOne(\App\Modules\Quiz\Models\Assignment::class);
    }
}