<?php

namespace App\Modules\Earning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Modules\Lecturer\Models\Lecturer;
use App\Models\User;

class Earning extends Model
{
    use HasFactory;
    
    protected $guarded = [];

    // Important: Define relationship to the other modules
    public function lecturer()
    {
        return $this->belongsTo(Lecturer::class);
    }

    public function payer()
    {
        return $this->belongsTo(User::class, 'payer_id');
    }

    public function earnable()
    {
        return $this->morphTo();
    }
}