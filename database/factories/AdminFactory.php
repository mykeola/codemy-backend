<?php

namespace Database\Factories;

use App\Modules\Admin\Models\Admin;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class AdminFactory extends Factory
{
    protected $model = Admin::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(), // Random name is better for generating lists
            'email' => $this->faker->unique()->safeEmail(),
            'password' => Hash::make('password'), // default password
            'role' => 'admin',
        ];
    }

    /**
     * Indicate that the user should be a Super Admin.
     */
    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Super Admin',
            'role' => 'super_admin', // ✅ Override role
        ]);
    }
}