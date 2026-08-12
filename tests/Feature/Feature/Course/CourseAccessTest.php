<?php

namespace Tests\Feature\Feature\Course;

use Tests\TestCase;
use App\Models\User;
// FIX 1: Point to the correct location of your Course model
use App\Modules\Course\Models\Course; 
use Illuminate\Foundation\Testing\RefreshDatabase;

class CourseAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TIER 1: BASIC FREE (The 10 Free Courses)
     */
    public function test_any_user_can_access_basic_free_tier_courses()
    {
        $user = User::factory()->create();
        
        $freeCourse = Course::factory()->create([
            'is_free_tier' => true,
            'price' => 5000, 
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('courses.show', $freeCourse->id));

        $response->assertStatus(200);
    }

    /**
     * TIER 2: SUBSCRIBER (The 100 Courses)
     */
    public function test_subscriber_can_access_subscription_courses()
    {
        // FIX 2: Use the correct column 'subscription_expires_at'
        $subscriber = User::factory()->create([
            'is_subscriber' => true,
            'subscription_expires_at' => now()->addMonth()
        ]);

        $subCourse = Course::factory()->create([
            'is_free_tier' => false,
            'price' => null 
        ]);

        $this->actingAs($subscriber)
            ->getJson(route('courses.show', $subCourse->id))
            ->assertStatus(200);
    }

    public function test_expired_subscriber_cannot_access_subscription_courses()
    {
        $expiredUser = User::factory()->create([
            'is_subscriber' => true,
            'subscription_expires_at' => now()->subDay() 
        ]);

        $subCourse = Course::factory()->create([
            'is_free_tier' => false,
            'price' => null
        ]);

        // CHANGE: Expect 200, but verify access is denied in JSON
        $this->actingAs($expiredUser)
            ->getJson(route('courses.show', $subCourse->id))
            ->assertStatus(200) 
            ->assertJson(['data' => ['access_granted' => false]]); 
    }

    /**
     * TIER 3: INDIVIDUAL BUYER
     */
    public function test_individual_buyer_can_access_purchased_course()
    {
        $user = User::factory()->create(['is_subscriber' => false]);
        
        $premiumCourse = Course::factory()->create([
            'is_free_tier' => false,
            'price' => 50000 
        ]);

        // Manually attach the purchase
        $user->purchasedCourses()->attach($premiumCourse->id, [
            'access_type' => 'purchased',
            'price_paid' => 50000
        ]);

        $this->actingAs($user)
            ->getJson(route('courses.show', $premiumCourse->id))
            ->assertStatus(200);
    }
    
    public function test_non_buyer_cannot_access_premium_course()
    {
        $user = User::factory()->create(['is_subscriber' => false]);
        
        $premiumCourse = Course::factory()->create([
            'is_free_tier' => false,
            'price' => 50000 
        ]);

        // CHANGE: Expect 200, but verify access is denied in JSON
        $this->actingAs($user)
            ->getJson(route('courses.show', $premiumCourse->id))
            ->assertStatus(200)
            ->assertJson(['data' => ['access_granted' => false]]);
    }
}