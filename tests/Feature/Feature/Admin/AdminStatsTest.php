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

        // Simulate Earnings instead of course_user
        DB::table('earnings')->insert([
            ['lecturer_id' => 1, 'earnable_type' => 'App\Models\User', 'earnable_id' => 1, 'type' => 'course_sale', 'transaction_reference' => 'TEST_REF_1', 'amount' => 4500, 'platform_fee' => 5000, 'status' => 'completed', 'created_at' => now(), 'updated_at' => now()],
            ['lecturer_id' => 1, 'earnable_type' => 'App\Models\User', 'earnable_id' => 2, 'type' => 'course_sale', 'transaction_reference' => 'TEST_REF_2', 'amount' => 4500, 'platform_fee' => 5000, 'status' => 'completed', 'created_at' => now(), 'updated_at' => now()]
        ]);

        $response = $this->actingAs($admin, 'sanctum')
                         ->getJson('/api/admin/dashboard');

        $response->assertStatus(200)
                 ->assertJson([
                     'stats' => [
                         'revenue' => 10000, // 5000 + 5000
                         'courses' => 1
                     ]
                 ]);
    }
}