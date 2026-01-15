<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Modules\Course\Models\Course;
use App\Modules\Course\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Modules\Lecturer\Models\Lecturer; // <--- Import this

class DevSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create lecturers

        // $lecturer = User::create([
        //     'name' => 'Dr. Lecturer',
        //     'email' => 'lecturer@test.com',
        //     'password' => Hash::make('password123'),
        //     'role' => 'lecturer'
        // ]);
        $lecturer = Lecturer::create([
            'name' => 'Osang Daniel',
            'email' => 'osangdaniel@gmail.com',
            'password' => Hash::make('danielmark'),
        ]);

        // Create student (subscriber)

        $student = User::create([
            'name' => 'Test Student',
            'email' => 'student@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'is_subscriber' => true,
            'subscription_expires_at' => now()->addMonth()
        ]);

        // Create course

        $course = Course::create([
            'lecturer_id' => $lecturer->id,
            'title' => 'Intro to Laravel',
            'slug' => Str::slug('Intro to laravel'),
            'description' => 'Master the basics',
            'price' => 10000,
            'is_published' => true,
            'is_free_tier' => false
        ]);

        // Create lesson

        Lesson::create([
            'course_id' => $course->id,
            'title' => 'Installation',
            'video_url' => 'https://youtube.com/watch?v=example',
            'duration_minutes' => 10,
            'position' => 1,
            'is_preview' => true,
        ]);
    }
}
