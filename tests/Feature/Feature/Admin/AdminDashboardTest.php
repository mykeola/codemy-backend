<?php

namespace Tests\Feature\Feature\Admin;

use Tests\TestCase;
use App\Modules\Admin\Models\Admin;
use App\Modules\Lecturer\Models\Lecturer;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_pending_lecturers_list()
    {
        // 1. Setup
        $admin = Admin::factory()->create();
        
        // 2. Create Data
        // Target: Should see this one
        $pending = Lecturer::factory()->create(['name' => 'Pending Guy', 'is_verified' => false]);
        // Distraction: Should NOT see this one (already done)
        $verified = Lecturer::factory()->create(['name' => 'Verified Guy', 'is_verified' => true]);

        // 3. Act
        $response = $this->actingAs($admin, 'sanctum')
                         ->getJson('/api/admin/lecturers?status=pending');

        // 4. Assert
        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data') // Only 1 pending
                 ->assertJsonFragment(['name' => 'Pending Guy'])
                 ->assertJsonMissing(['name' => 'Verified Guy']);
    }
}