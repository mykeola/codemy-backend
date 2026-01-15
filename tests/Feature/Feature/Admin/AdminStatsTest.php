<?php

namespace Tests\Feature\Feature\Admin;

use Tests\TestCase;
use App\Modules\Admin\Models\Admin;
use App\Models\User;
use App\Modules\Course\Models\Course;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AdminStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_total_platform_revenue()
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $course = Course::factory()->create(['price' => 5000]);

        // Simulate 2 Purchases
        DB::table('course_user')->insert([
            ['user_id' => $user->id, 'course_id' => $course->id, 'price_paid' => 5000, 'access_type' => 'purchased'],
            ['user_id' => User::factory()->create()->id, 'course_id' => $course->id, 'price_paid' => 5000, 'access_type' => 'purchased']
        ]);

        $response = $this->actingAs($admin, 'sanctum')
                         ->getJson('/api/admin/stats');

        $response->assertStatus(200)
                 ->assertJson([
                     'total_revenue' => 10000, // 5000 + 5000
                     'total_courses' => 1
                 ]);
    }
}