<?php

namespace App\Modules\Student\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar_url' => $this->getAvatarUrl(),
            'is_subscriber' => $this->is_subscriber,
            'subscription_plan' => $this->subscription_plan,
            'subscription_expires_at' => $this->subscription_expires_at,
            'subscription_days_left' => $this->subscription_days_left,
            'quota_status' => $this->quota_status,
            'role' => 'student',
        ];
    }

    private function getAvatarUrl()
    {
        $avatar = $this->avatar ?? $this->profile_image_url;
        
        if (!$avatar) {
            return null;
        }

        if (str_starts_with($avatar, 'http')) {
            return $avatar;
        }

        return asset('storage/' . $avatar);
    }
}
