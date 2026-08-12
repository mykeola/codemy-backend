<?php

namespace App\Modules\Lecturer\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory; // <--- Import this

class Lecturer extends Authenticatable
{
    use HasApiTokens, Notifiable, HasFactory; // <--- Add this

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'social_links' => 'array',
        'is_verified' => 'boolean',
        'publications' => 'array',
        'certifications' => 'array',
    ];

    // 1. Tell Laravel to always include 'role' and 'avatar_url' in the JSON
    protected $appends = ['role', 'avatar_url']; 

    public function getAvatarUrlAttribute()
    {
        if (!$this->avatar) return null;
        if (str_starts_with($this->avatar, 'http')) return $this->avatar;
        return asset('storage/' . $this->avatar);
    }
    // 2. Define what 'role' returns
    public function getRoleAttribute()
    {
        return 'lecturer';
    }

    // Explicitly link to the factory we are about to create
    protected static function newFactory()
    {
        return \Database\Factories\LecturerFactory::new();
    }
}