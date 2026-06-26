<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_build_full_graph(): void
    {
        $booking = Booking::factory()->create();
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'pending']);
        $this->assertDatabaseHas('provider_profiles', ['id' => $booking->provider_profile_id]);

        Wishlist::create([
            'customer_id' => $booking->customer_id,
            'provider_profile_id' => $booking->provider_profile_id,
        ]);
        $this->assertDatabaseCount('wishlists', 1);
    }
}
