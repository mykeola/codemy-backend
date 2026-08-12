<?php

namespace App\Modules\Course\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Modules\Student\Resources\StudentResource;

class ReviewResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'user' => new StudentResource($this->whenLoaded('user')),
            'created_at' => $this->created_at,
        ];
    }
}
