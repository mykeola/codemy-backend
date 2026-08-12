<?php

namespace App\Modules\Course\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

class LessonResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'title' => $this->title,
            'description' => $this->description,
            'duration_minutes' => $this->duration_minutes,
            'position' => $this->position,
            'is_preview' => $this->is_preview,
            'video_url' => $this->when(!in_array('video_url', $this->resource->getHidden()), function() {
                return $this->getVideoUrl();
            }),
            'materials' => $this->when(!in_array('materials', $this->resource->getHidden()), function() {
                return $this->whenLoaded('materials');
            }),
            'quiz_id' => $this->quiz?->id,
        ];
    }

    private function getVideoUrl()
    {
        if (!$this->video_url) {
            return null;
        }

        // If it's already a full URL or a signed route (already processed in controller), return it
        if (str_starts_with($this->video_url, 'http')) {
            return $this->video_url;
        }

        // Default to storage asset for previews or simple access
        return asset('storage/' . $this->video_url);
    }
}
