<?php

namespace Tests\Feature;

use App\Models\PartnerValuableFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PartnerValuableFeedbackPageVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_partner_valuable_feedback_filters_by_page_and_super_admin_can_update_pages(): void
    {
        PartnerValuableFeedback::query()->update(['is_active' => false]);

        $superAdmin = User::create([
            'name' => 'Feedback Super Admin',
            'email' => 'pvf-sa-' . uniqid() . '@carwash.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        // Upload Home-only feedback
        $homeRes = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/super-admin/partner-valuable-feedback', [
                'name' => 'Home Partner',
                'city' => 'Delhi',
                'quote' => 'Great support on Home!',
                'pages_provided' => '1',
                'pages' => ['home'],
            ])
            ->assertCreated();
        $homeId = $homeRes->json('id');

        // Upload Outlet-only feedback
        $outletRes = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/super-admin/partner-valuable-feedback', [
                'name' => 'Outlet Partner',
                'city' => 'Mumbai',
                'quote' => 'Great support on Outlet!',
                'pages_provided' => '1',
                'pages' => ['outlet'],
            ])
            ->assertCreated();
        $outletId = $outletRes->json('id');

        // Upload Both Home & Outlet feedback
        $bothRes = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/super-admin/partner-valuable-feedback', [
                'name' => 'Both Partner',
                'city' => 'Pune',
                'quote' => 'Shown on both!',
                'pages_provided' => '1',
                'pages' => ['home', 'outlet'],
            ])
            ->assertCreated();
        $bothId = $bothRes->json('id');

        $homeIds = collect($this->getJson('/api/partner-valuable-feedback?page=home')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEqualsCanonicalizing([$homeId, $bothId], $homeIds);

        $outletIds = collect($this->getJson('/api/partner-valuable-feedback?page=outlet')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEqualsCanonicalizing([$outletId, $bothId], $outletIds);

        $partnerIds = collect($this->getJson('/api/partner-valuable-feedback?page=become_partner')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEquals([], $partnerIds);

        // SuperAdmin updates home-only item to show on Home + Outlet
        $this->actingAs($superAdmin, 'sanctum')
            ->putJson("/api/super-admin/partner-valuable-feedback/{$homeId}", [
                'pages' => ['home', 'outlet'],
            ])
            ->assertOk()
            ->assertJsonPath('pages', ['home', 'outlet']);

        $outletIdsAfter = collect($this->getJson('/api/partner-valuable-feedback?page=outlet')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEqualsCanonicalizing([$homeId, $outletId, $bothId], $outletIdsAfter);
    }
}
