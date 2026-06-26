<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_returns_only_approved_providers(): void
    {
        ProviderProfile::factory()->approved()->create();
        ProviderProfile::factory()->create(); // pending

        $res = $this->getJson('/api/v1/providers');

        $res->assertOk();
        $this->assertCount(1, $res->json('data.items'));
    }

    public function test_filter_by_category_and_city_and_min_rating(): void
    {
        $cat = Category::factory()->create();
        ProviderProfile::factory()->approved()->create(['category_id' => $cat->id, 'city' => 'Tripoli', 'rating_avg' => 4.8]);
        ProviderProfile::factory()->approved()->create(['city' => 'Tripoli', 'rating_avg' => 2.0]);
        ProviderProfile::factory()->approved()->create(['city' => 'Benghazi']);

        $res = $this->getJson("/api/v1/providers?category_id={$cat->id}&city=Tripoli&min_rating=4");

        $res->assertOk();
        $items = $res->json('data.items');
        $this->assertCount(1, $items);
        $this->assertSame('Tripoli', $items[0]['city']);
    }

    public function test_search_excludes_suspended_provider_user(): void
    {
        $suspended = User::factory()->provider()->suspended()->create();
        ProviderProfile::factory()->approved()->create(['user_id' => $suspended->id]);
        ProviderProfile::factory()->approved()->create(); // active provider user

        $res = $this->getJson('/api/v1/providers');
        $this->assertCount(1, $res->json('data.items'));
    }

    public function test_show_returns_approved_profile(): void
    {
        $p = ProviderProfile::factory()->approved()->create();
        $this->getJson("/api/v1/providers/{$p->id}")->assertOk()->assertJsonPath('data.id', $p->id);
    }

    public function test_show_404_for_pending_profile(): void
    {
        $p = ProviderProfile::factory()->create();
        $this->getJson("/api/v1/providers/{$p->id}")->assertStatus(404);
    }
}
