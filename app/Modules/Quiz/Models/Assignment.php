<?php
namespace App\Modules\Quiz\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Course\Models\Lesson; // 1. Import the Lesson Model

class Assignment extends Model
{
    protected $guarded = [];

    // 2. Add this missing relationship
    public function lesson() {
        return $this->belongsTo(Lesson::class);
    }

    public function questions() {
        return $this->hasMany(Question::class);
    }
}