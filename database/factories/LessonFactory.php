<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Modules\Course\Models\Lesson;
use App\Modules\Course\Models\Course;

class LessonFactory extends Factory
{
    protected $model = Lesson::class;

    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'title' => $this->faker->sentence(),
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'position' => $this->faker->numberBetween(1, 10),
            'duration_minutes' => 10, // Added to match your migration
            'is_preview' => false,
        ];
    }
}