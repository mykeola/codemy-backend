<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Carbon\Carbon; // Import Carbon for date handling if needed manually

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_subscriber',
        'subscription_plan',
        'subscription_expires_at',
        'role',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     * CRITICAL STEP: Add subscription_expires_at here.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_subscriber' => 'boolean', // Good practice
            'subscription_expires_at' => 'datetime', // <--- REQUIRED for isFuture() to work
        ];
    }

    // ✅ 1. Add 'avatar_url' to the appends list
    protected $appends = ['avatar_url', 'quota_status', 'subscription_days_left'];

    public function getSubscriptionDaysLeftAttribute()
    {
        if (!$this->subscription_expires_at || !$this->is_subscriber) {
            return null;
        }

        $expiry = Carbon::parse($this->subscription_expires_at);
        if ($expiry->isPast()) {
            return 0;
        }

        return (int) now()->diffInDays($expiry, false) + 1; // +1 to be inclusive of the final day
    }

    public function getAvatarUrlAttribute()
    {
        if (!$this->avatar) {
            return null; // Frontend handles null by showing initials
        }

        // If it's already a full link (e.g., Google login photo), return it
        if (str_starts_with($this->avatar, 'http')) {
            return $this->avatar;
        }

        // Otherwise, generate the full localhost URL
        return asset('storage/' . $this->avatar);
    }

    public function getQuotaStatusAttribute()
    {
        $settings = \App\Modules\Admin\Models\SystemSetting::current();
        $limit = $this->is_subscriber ? $settings->premium_monthly_quota : $settings->free_tier_monthly_quota;
        
        $used = $this->purchasedCourses()
            ->wherePivot('access_type', 'enrolled')
            ->wherePivot('created_at', '>=', now()->startOfMonth())
            ->count();

        return [
            'limit' => (int)$limit,
            'used' => (int)$used,
            'remaining' => (int)max(0, $limit - $used),
            'percent' => $limit > 0 ? round(($used / $limit) * 100) : 0,
        ];
    }

    // --- RELATIONSHIPS ---

    public function completedLessons()
    {
        // Make sure this namespace matches where your Lesson model actually lives
        // If your models are in App\Models, change this to \App\Models\Lesson::class
        return $this->belongsToMany(
            \App\Modules\Course\Models\Lesson::class, 
            'lesson_completions', 
            'user_id', 
            'lesson_id',
            // 'lesson_user'
        )->withPivot('completed_at');
    }
    
    public function purchasedCourses()
    {
        // Make sure this namespace matches where your Course model lives
        return $this->belongsToMany(
            \App\Modules\Course\Models\Course::class, 
            'course_user',
            'user_id', 
            'course_id'
        )
        ->withPivot(['access_type', 'price_paid', 'purchased_at'])
        ->withTimestamps();
    }

    // --- HELPER METHODS ---

    /**
     * Check if the user has a valid, unexpired subscription.
     * This is used by CourseController to grant Tier 2 Access.
     */
    public function hasActiveSubscription()
    {
        return $this->is_subscriber && 
               $this->subscription_expires_at && 
               $this->subscription_expires_at->isFuture();
    }
}