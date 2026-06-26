<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_pending_booking(): void
    {
        $provider = ProviderProfile::factory()->approved()->create();
        Sanctum::actingAs(User::factory()->create());

        $res = $this->postJson('/api/v1/bookings', [
            'provider_profile_id' => $provider->id,
            'service_description' => 'Fix my sink',
            'preferred_date' => now()->addWeek()->toDateString(),
        ]);

        $res->assertCreated()->assertJsonPath('data.status', 'pending');
        $this->assertDatabaseHas('bookings', ['provider_profile_id' => $provider->id, 'status' => 'pending']);
    }

    public function test_cannot_book_unapproved_provider(): void
    {
        $provider = ProviderProfile::factory()->create(); // pending
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/bookings', [
            'provider_profile_id' => $provider->id,
            'service_description' => 'x',
        ])->assertStatus(422);
    }

    public function test_provider_can_accept_then_not_re_reject(): void
    {
        $providerUser = User::factory()->provider()->create();
        $profile = ProviderProfile::factory()->approved()->create(['user_id' => $providerUser->id]);
        $booking = Booking::factory()->create(['provider_profile_id' => $profile->id]);

        Sanctum::actingAs($providerUser);
        $this->patchJson("/api/v1/bookings/{$booking->id}/accept")->assertOk()->assertJsonPath('data.status', 'accepted');
        $this->patchJson("/api/v1/bookings/{$booking->id}/reject")->assertStatus(422);
    }

    public function test_customer_can_cancel_own_booking(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->create(['customer_id' => $customer->id]);

        Sanctum::actingAs($customer);
        $this->patchJson("/api/v1/bookings/{$booking->id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
    }

    public function test_provider_cannot_accept_other_providers_booking(): void
    {
        $booking = Booking::factory()->create();
        Sanctum::actingAs(User::factory()->provider()->create());

        $this->patchJson("/api/v1/bookings/{$booking->id}/accept")->assertStatus(403);
    }

    public function test_index_is_role_aware(): void
    {
        $customer = User::factory()->create();
        Booking::factory()->create(['customer_id' => $customer->id]);
        Booking::factory()->create(); // someone else

        Sanctum::actingAs($customer);
        $res = $this->getJson('/api/v1/bookings');
        $res->assertOk();
        $this->assertCount(1, $res->json('data'));
    }
}
