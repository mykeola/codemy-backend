<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $guarded = [];
    
    // Helper to get the single instance
    public static function current()
    {
        return self::first() ?? self::create([]);
    }
}