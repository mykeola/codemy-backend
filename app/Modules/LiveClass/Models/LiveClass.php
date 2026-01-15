<?php

namespace App\Modules\LiveClass\Models;

use Illuminate\Database\Eloquent\Model;

class LiveClass extends Model
{
    protected $guarded = [];

    // Helper to check if it's currently live
    public function isLive()
    {
        return $this->status === 'live';
    }
}