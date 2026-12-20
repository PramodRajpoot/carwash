<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BannerPageVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_banners_filter_by_selected_pages_and_super_admin_can_update_pages(): void
    {
        // Deactivate any existing banners inside this transaction so assertions are deterministic
        Banner::query()->update(['is_active' => false]);

        $superAdmin = User::create([
            'name'     => 'Banner Super Admin',
            'email'    => 'banner-sa-' . uniqid() . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'super_admin',
            'status'   => 'active',
        ]);

        // Banner 1: Home & Outlet
        $b1 = Banner::create([
            'image_path' => '/images/banners/test1.jpg',
            'order'      => 1,
            'is_active'  => true,
            'pages'      => ['home', 'outlet'],
        ]);

        // Banner 2: Outlet only
        $b2 = Banner::create([
            'image_path' => '/images/banners/test2.jpg',
            'order'      => 2,
            'is_active'  => true,
            'pages'      => ['outlet'],
        ]);

        // Banner 3: Home only
        $b3 = Banner::create([
            'image_path' => '/images/banners/test3.jpg',
            'order'      => 3,
            'is_active'  => true,
            'pages'      => ['home'],
        ]);

        // Inactive banner assigned to Become Partner should stay hidden
        Banner::create([
            'image_path' => '/images/banners/test4.jpg',
            'order'      => 4,
            'is_active'  => false,
            'pages'      => ['become_partner'],
        ]);

        // Home page should get b1 and b3
        $homeIds = collect($this->getJson('/api/banners?page=home')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEquals([$b1->id, $b3->id], $homeIds);

        // Outlet page should get b1 and b2
        $outletIds = collect($this->getJson('/api/banners?page=outlet')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEquals([$b1->id, $b2->id], $outletIds);

        // Become Partner page should currently get none
        $partnerIds = collect($this->getJson('/api/banners?page=become_partner')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEquals([], $partnerIds);

        // Super Admin updates b2 to show on Become Partner + Outlet
        $this->actingAs($superAdmin, 'sanctum')
            ->putJson("/api/super-admin/banners/{$b2->id}", [
                'order'     => 2,
                'is_active' => true,
                'pages'     => ['outlet', 'become_partner'],
            ])
            ->assertOk()
            ->assertJsonPath('banner.pages', ['outlet', 'become_partner']);

        $partnerIdsAfter = collect($this->getJson('/api/banners?page=become_partner')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEquals([$b2->id], $partnerIdsAfter);

        // Super Admin can clear all pages on b3
        $this->actingAs($superAdmin, 'sanctum')
            ->putJson("/api/super-admin/banners/{$b3->id}", [
                'pages' => [],
            ])
            ->assertOk()
            ->assertJsonPath('banner.pages', []);

        $homeIdsAfter = collect($this->getJson('/api/banners?page=home')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEquals([$b1->id], $homeIdsAfter);
    }
}
