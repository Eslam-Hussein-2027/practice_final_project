<?php

namespace Tests\Feature;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_pending_providers(): void
    {
        ProviderProfile::factory()->create(); // pending
        ProviderProfile::factory()->approved()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $res = $this->getJson('/api/v1/admin/providers?status=pending');
        $res->assertOk();
        $this->assertCount(1, $res->json('data.items'));
    }

    public function test_admin_can_approve_provider(): void
    {
        $p = ProviderProfile::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/v1/admin/providers/{$p->id}/approve")->assertOk();
        $this->assertDatabaseHas('provider_profiles', ['id' => $p->id, 'status' => 'approved']);
    }

    public function test_admin_can_reject_provider(): void
    {
        $p = ProviderProfile::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/v1/admin/providers/{$p->id}/reject")->assertOk();
        $this->assertDatabaseHas('provider_profiles', ['id' => $p->id, 'status' => 'rejected']);
    }

    public function test_non_admin_is_forbidden(): void
    {
        $p = ProviderProfile::factory()->create();
        Sanctum::actingAs(User::factory()->create()); // customer

        $this->patchJson("/api/v1/admin/providers/{$p->id}/approve")->assertStatus(403);
    }

    public function test_admin_can_suspend_and_activate_user(): void
    {
        $target = User::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/v1/admin/users/{$target->id}/suspend")->assertOk();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'suspended']);

        $this->patchJson("/api/v1/admin/users/{$target->id}/activate")->assertOk();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'active']);
    }
}
