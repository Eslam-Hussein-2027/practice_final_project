<?php

namespace Tests\Feature;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_add_to_wishlist(): void
    {
        $provider = ProviderProfile::factory()->approved()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/wishlist', ['provider_profile_id' => $provider->id])->assertCreated();
        $this->assertDatabaseCount('wishlists', 1);
    }

    public function test_duplicate_add_is_idempotent(): void
    {
        $provider = ProviderProfile::factory()->approved()->create();
        $customer = User::factory()->create();
        Sanctum::actingAs($customer);

        $this->postJson('/api/v1/wishlist', ['provider_profile_id' => $provider->id])->assertCreated();
        $this->postJson('/api/v1/wishlist', ['provider_profile_id' => $provider->id])->assertSuccessful();
        $this->assertDatabaseCount('wishlists', 1);
    }

    public function test_customer_can_list_and_remove(): void
    {
        $provider = ProviderProfile::factory()->approved()->create();
        $customer = User::factory()->create();
        Sanctum::actingAs($customer);
        $this->postJson('/api/v1/wishlist', ['provider_profile_id' => $provider->id]);

        $this->getJson('/api/v1/wishlist')->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/api/v1/wishlist/{$provider->id}")->assertOk();
        $this->assertDatabaseCount('wishlists', 0);
    }

    public function test_non_customer_forbidden(): void
    {
        $provider = ProviderProfile::factory()->approved()->create();
        Sanctum::actingAs(User::factory()->provider()->create());

        $this->postJson('/api/v1/wishlist', ['provider_profile_id' => $provider->id])->assertStatus(403);
    }
}
