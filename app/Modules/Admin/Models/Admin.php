<?php

namespace App\Modules\Admin\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory; // <--- 1. Import this

class Admin extends Authenticatable
{
    use HasApiTokens, HasFactory; // <--- 2. Add this

    protected $guarded = [];

    protected $hidden = [
        'password', 
        'remember_token'
    ];
    
    // Helper to check permission
    public function isSuperAdmin()
    {
        return $this->role === 'super_admin';
    }
    
    // 3. Link to the factory explicitly
    protected static function newFactory()
    {
        return \Database\Factories\AdminFactory::new();
    }
}