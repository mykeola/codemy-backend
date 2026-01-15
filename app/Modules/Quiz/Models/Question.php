<?php
namespace App\Modules\Quiz\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $guarded = [];
    protected $casts = ['options' => 'array']; // Auto-convert JSON to Array
}