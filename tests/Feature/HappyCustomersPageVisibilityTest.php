<?php

namespace Tests\Feature;

use App\Models\PartnerFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HappyCustomersPageVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_happy_customers_filter_by_page_and_super_admin_can_update_pages(): void
    {
        PartnerFeedback::query()->update(['is_active' => false]);

        $superAdmin = User::create([
            'name' => 'Happy Customers Super Admin',
            'email' => 'hc-sa-' . uniqid() . '@carwash.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        // Home only
        $homeRes = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/super-admin/partner-feedback', [
                'city' => 'Delhi',
                'quote' => 'Home customer quote',
                'pages_provided' => '1',
                'pages' => ['home'],
            ])
            ->assertCreated();
        $homeId = $homeRes->json('id');

        // Outlet only
        $outletRes = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/super-admin/partner-feedback', [
                'city' => 'Mumbai',
                'quote' => 'Outlet customer quote',
                'pages_provided' => '1',
                'pages' => ['outlet'],
            ])
            ->assertCreated();
        $outletId = $outletRes->json('id');

        // Both Home & Outlet
        $bothRes = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/super-admin/partner-feedback', [
                'city' => 'Pune',
                'quote' => 'Both pages quote',
                'pages_provided' => '1',
                'pages' => ['home', 'outlet'],
            ])
            ->assertCreated();
        $bothId = $bothRes->json('id');

        $homeIds = collect($this->getJson('/api/partner-feedback?page=home')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEqualsCanonicalizing([$homeId, $bothId], $homeIds);

        $outletIds = collect($this->getJson('/api/partner-feedback?page=outlet')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEqualsCanonicalizing([$outletId, $bothId], $outletIds);

        // Update home-only entry to show on both Home & Outlet
        $this->actingAs($superAdmin, 'sanctum')
            ->putJson("/api/super-admin/partner-feedback/{$homeId}", [
                'pages' => ['home', 'outlet'],
            ])
            ->assertOk()
            ->assertJsonPath('pages', ['home', 'outlet']);

        $outletIdsAfter = collect($this->getJson('/api/partner-feedback?page=outlet')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEqualsCanonicalizing([$homeId, $outletId, $bothId], $outletIdsAfter);
    }
}
