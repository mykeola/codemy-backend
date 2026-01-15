<?php

namespace App\Modules\Course\Models;

use Illuminate\Database\Eloquent\Model;

class LessonMaterial extends Model
{
    protected $fillable = ['lesson_id', 'title', 'file_path', 'file_type'];

    // Helper to get full URL
    public function getFileUrlAttribute()
    {
        return asset('storage/' . $this->file_path);
    }
    
}

