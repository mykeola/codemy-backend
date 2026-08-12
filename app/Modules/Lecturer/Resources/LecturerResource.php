<?php

namespace App\Modules\Lecturer\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LecturerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar_url' => $this->getAvatarUrl(),
            'role' => 'lecturer',
        ];
    }

    private function getAvatarUrl()
    {
        if (!$this->profile_image_url) {
            return null;
        }

        if (str_starts_with($this->profile_image_url, 'http')) {
            return $this->profile_image_url;
        }

        return asset('storage/' . $this->profile_image_url);
    }
}
