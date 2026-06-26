<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register(): void
    {
        $res = $this->postJson('/api/v1/register', [
            'name' => 'Ali',
            'email' => 'ali@example.com',
            'phone' => '0911111111',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'customer',
            'city' => 'Tripoli',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.user.email', 'ali@example.com')
            ->assertJsonPath('data.user.role', 'customer');
        $this->assertNotNull($res->json('data.token'));
        $this->assertDatabaseHas('users', ['email' => 'ali@example.com', 'role' => 'customer']);
    }

    public function test_provider_registration_creates_pending_profile(): void
    {
        $category = Category::factory()->create();

        $res = $this->postJson('/api/v1/register', [
            'name' => 'Pro',
            'email' => 'pro@example.com',
            'phone' => '0922222222',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'provider',
            'city' => 'Benghazi',
            'category_id' => $category->id,
            'headline' => 'Master plumber',
        ]);

        $res->assertCreated();
        $user = User::where('email', 'pro@example.com')->first();
        $this->assertDatabaseHas('provider_profiles', [
            'user_id' => $user->id,
            'category_id' => $category->id,
            'status' => 'pending',
        ]);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dupe@example.com']);

        $this->postJson('/api/v1/register', [
            'name' => 'X',
            'email' => 'dupe@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'customer',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }
}
