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

    public function test_provider_registration_creates_approved_profile(): void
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
            'status' => 'approved',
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

    public function test_user_can_login_with_email(): void
    {
        User::factory()->create(['email' => 'me@example.com']);

        $this->postJson('/api/v1/login', ['login' => 'me@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.user.email', 'me@example.com')
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_user_can_login_with_phone(): void
    {
        User::factory()->create(['phone' => '0933333333']);

        $this->postJson('/api/v1/login', ['login' => '0933333333', 'password' => 'password'])
            ->assertOk();
    }

    public function test_login_fails_with_bad_password(): void
    {
        User::factory()->create(['email' => 'me@example.com']);

        $this->postJson('/api/v1/login', ['login' => 'me@example.com', 'password' => 'wrong'])
            ->assertStatus(422);
    }

    public function test_suspended_user_cannot_login(): void
    {
        User::factory()->suspended()->create(['email' => 'banned@example.com']);

        $this->postJson('/api/v1/login', ['login' => 'banned@example.com', 'password' => 'password'])
            ->assertStatus(403);
    }

    public function test_me_requires_auth(): void
    {
        $this->getJson('/api/v1/me')->assertStatus(401);
    }
}
