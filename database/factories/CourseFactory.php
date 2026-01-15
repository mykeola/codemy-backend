<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Modules\Course\Models\Course;
use App\Models\User;
use App\Modules\Lecturer\Models\Lecturer; // <--- THIS LINE WAS MISSING OR INCORRECT

class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(),
            'slug' => $this->faker->slug(),
            'description' => $this->faker->paragraph(),
            'thumbnail_url' => $this->faker->imageUrl(),
            'price' => 10000,
            'is_published' => true,
            'is_free_tier' => false,
            // Create a User with the role of lecturer automatically
            // 'lecturer_id' => User::factory()->state(['role' => 'lecturer']),
            'lecturer_id' => Lecturer::factory(),
        ];
    }
}