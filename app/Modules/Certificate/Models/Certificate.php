<?php

namespace App\Modules\Certificate\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $guarded = [];

    protected $casts = [
        'issued_at' => 'datetime', // <--- This magic line converts the string to a Date object
    ];

    public function user() {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function course() {
        return $this->belongsTo(\App\Modules\Course\Models\Course::class);
    }
}