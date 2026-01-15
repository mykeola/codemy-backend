<?php

namespace Database\Factories;

use App\Modules\Lecturer\Models\Lecturer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class LecturerFactory extends Factory
{
    // Important: Tell the factory which model it belongs to
    protected $model = Lecturer::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'is_verified' => true, // Default them to verified for easier testing
            'bio' => $this->faker->sentence(),
        ];
    }
}