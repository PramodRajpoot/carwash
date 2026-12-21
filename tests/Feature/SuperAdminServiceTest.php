<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class SuperAdminServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected ServiceCategory $category;
    protected ServicePackage $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        $this->category = ServiceCategory::create([
            'name' => 'Test Category',
            'status' => 'active',
        ]);

        $this->service = ServicePackage::create([
            'category_id' => $this->category->id,
            'name' => 'Original Teflon Coating',
            'description' => 'Original description',
            'vehicle_type' => 'hatchback',
            'price' => 2000,
            'frequency_days' => 1,
            'max_bookings' => 1,
            'is_addon' => false,
            'is_subscription' => false,
        ]);
    }

    public function test_super_admin_can_update_service_with_boolean_strings_and_extra_fields(): void
    {
        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->postJson("/api/super-admin/services/{$this->service->id}", [
                'name' => 'Teflon Coating Updated',
                'category_id' => $this->category->id,
                'description' => 'Updated description',
                'vehicle_type' => 'hatchback',
                'price' => 2500,
                'frequency_days' => 1,
                'max_bookings' => 2000,
                'is_addon' => '0',
                'is_subscription' => 'false',
                'category' => '[object Object]',
                'addons' => '[object Object]',
                'extra_dummy_key' => 'irrelevant',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service updated successfully.',
            ]);

        $this->service->refresh();
        $this->assertEquals('Teflon Coating Updated', $this->service->name);
        $this->assertEquals(2500, $this->service->price);
        $this->assertEquals(2000, $this->service->max_bookings);
        $this->assertFalse($this->service->is_addon);
        $this->assertFalse($this->service->is_subscription);
    }

    public function test_super_admin_can_create_service_with_boolean_strings(): void
    {
        $response = $this->actingAs($this->superAdmin, 'sanctum')
            ->postJson('/api/super-admin/services', [
                'name' => 'Brand New Ceramic Coating',
                'category_id' => $this->category->id,
                'description' => 'Brand new ceramic description',
                'vehicle_type' => 'sedan',
                'price' => 4500,
                'frequency_days' => 30,
                'max_bookings' => 4,
                'is_addon' => '0',
                'is_subscription' => 'false',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service created successfully.',
            ]);

        $this->assertDatabaseHas('service_packages', [
            'name' => 'Brand New Ceramic Coating',
            'price' => 4500,
            'is_addon' => false,
            'is_subscription' => false,
            'show_starting_at' => false,
        ]);
    }

    public function test_super_admin_can_create_update_and_toggle_show_starting_at(): void
    {
        $outletCategory = ServiceCategory::create([
            'name' => 'Outlet',
            'status' => 'active',
        ]);

        // Create with show_starting_at enabled
        $createRes = $this->actingAs($this->superAdmin, 'sanctum')
            ->postJson('/api/super-admin/services', [
                'name' => 'Paint protection film ( PPF )',
                'category_id' => $outletCategory->id,
                'description' => "Protecting Your Car's Paint\n3 Y",
                'vehicle_type' => 'sedan',
                'price' => 95000,
                'frequency_days' => 1,
                'max_bookings' => 1,
                'is_addon' => '0',
                'show_starting_at' => '1',
            ]);

        $createRes->assertStatus(200)
            ->assertJsonPath('service.show_starting_at', true);

        $serviceId = $createRes->json('service.id');

        // Public /api/packages should expose show_starting_at boolean
        $packagesRes = $this->getJson('/api/packages')->assertOk();
        $createdPkg = collect($packagesRes->json())->firstWhere('id', $serviceId);
        $this->assertNotNull($createdPkg);
        $this->assertTrue($createdPkg['show_starting_at']);

        // Update via updateService to disable show_starting_at
        $this->actingAs($this->superAdmin, 'sanctum')
            ->postJson("/api/super-admin/services/{$serviceId}", [
                'name' => 'Paint protection film ( PPF )',
                'category_id' => $outletCategory->id,
                'vehicle_type' => 'sedan',
                'price' => 95000,
                'frequency_days' => 1,
                'max_bookings' => 1,
                'is_addon' => '0',
                'show_starting_at' => '0',
            ])
            ->assertStatus(200)
            ->assertJsonPath('service.show_starting_at', false);

        // Quick toggle endpoint enables it back
        $this->actingAs($this->superAdmin, 'sanctum')
            ->postJson("/api/super-admin/services/{$serviceId}/toggle-starting-at", [
                'show_starting_at' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('service.show_starting_at', true);

        // Quick toggle without explicit payload flips to false
        $this->actingAs($this->superAdmin, 'sanctum')
            ->postJson("/api/super-admin/services/{$serviceId}/toggle-starting-at")
            ->assertStatus(200)
            ->assertJsonPath('service.show_starting_at', false);

        // Non-super-admin cannot toggle
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/super-admin/services/{$serviceId}/toggle-starting-at")
            ->assertStatus(403);
    }
}
