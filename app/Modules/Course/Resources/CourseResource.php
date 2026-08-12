<?php

namespace App\Modules\Course\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Modules\Lecturer\Resources\LecturerResource;

class CourseResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => $this->price,
            'is_free_tier' => $this->is_free_tier,
            'is_premium' => $this->is_premium,
            'is_featured' => $this->is_featured,
            'is_published' => $this->is_published,
            'thumbnail_url' => $this->getThumbnailUrl(),
            'lecturer_id' => $this->lecturer_id,
            'lecturer' => new LecturerResource($this->whenLoaded('lecturer')),
            'lessons_count' => $this->lessons_count,
            'students_count' => $this->students_count,
            'average_rating' => $this->average_rating ?? 0,
            'rating_count' => $this->rating_count ?? 0,
            'total_hours' => $this->total_hours ?? 0,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            // Access control flag if explicitly set in controller
            'access_granted' => $this->resource->access_granted ?? null,
            // Include lessons if loaded and access is granted
            'lessons' => LessonResource::collection($this->whenLoaded('lessons')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
        ];
    }

    private function getThumbnailUrl()
    {
        if (!$this->thumbnail_url) {
            return null;
        }

        if (str_starts_with($this->thumbnail_url, 'http')) {
            return $this->thumbnail_url;
        }

        return asset('storage/' . $this->thumbnail_url);
    }
}
