<?php

namespace App\Modules\Marketplace\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes; // <--- Import
use App\Modules\Lecturer\Models\Lecturer;

class Product extends Model
{
    use SoftDeletes;
    
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean', // <--- Added
        'is_premium' => 'boolean',  // <--- Added
        'price' => 'decimal:2',
    ];

    // Relationship to the Seller (Lecturer)
    public function lecturer()
    {
        return $this->belongsTo(Lecturer::class, 'lecturer_id');
    }

    // This is the relationship used in LibraryController
    public function users()
    {
        return $this->belongsToMany(User::class, 'product_user', 'product_id', 'user_id')
                    ->withPivot('purchased_at');
    }
}