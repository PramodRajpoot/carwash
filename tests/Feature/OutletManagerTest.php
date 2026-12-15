<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Franchisee;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Washer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OutletManagerTest extends TestCase
{
    use DatabaseTransactions;

    private function seedCatalogAndActors(): array
    {
        $suffix = uniqid();

        $outletCat = ServiceCategory::create([
            'name'   => 'Outlet',
            'slug'   => 'outlet-' . $suffix,
            'status' => 'active',
        ]);

        $carwashCat = ServiceCategory::create([
            'name'   => 'Carwash',
            'slug'   => 'carwash-' . $suffix,
            'status' => 'active',
        ]);

        $outletPkg = ServicePackage::create([
            'category_id'     => $outletCat->id,
            'name'            => 'Outlet Studio Foam Wash ' . $suffix,
            'description'     => 'Studio wash',
            'vehicle_type'    => 'sedan',
            'price'           => 500,
            'frequency_days'  => 1,
            'max_bookings'    => 1,
            'is_addon'        => false,
            'is_subscription' => false,
        ]);

        $outletAddon = ServicePackage::create([
            'category_id'     => $outletCat->id,
            'name'            => 'Outlet Wax Addon ' . $suffix,
            'description'     => 'Addon',
            'vehicle_type'    => 'all',
            'price'           => 150,
            'frequency_days'  => 1,
            'max_bookings'    => 1,
            'is_addon'        => true,
            'is_subscription' => false,
        ]);

        $regularPkg = ServicePackage::create([
            'category_id'     => $carwashCat->id,
            'name'            => 'Doorstep Regular Wash ' . $suffix,
            'description'     => 'Doorstep wash',
            'vehicle_type'    => 'sedan',
            'price'           => 350,
            'frequency_days'  => 1,
            'max_bookings'    => 1,
            'is_addon'        => false,
            'is_subscription' => false,
        ]);

        $franchiseOwner = User::create([
            'name'     => 'Center Owner ' . $suffix,
            'email'    => 'center-' . $suffix . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'franchisee',
            'status'   => 'active',
        ]);

        $franchisee = Franchisee::create([
            'user_id'            => $franchiseOwner->id,
            'center_name'        => 'Outlet Hub Mumbai ' . $suffix,
            'address'            => 'Bandra West',
            'city'               => 'Mumbai',
            'royalty_percentage' => 10,
            'status'             => 'active',
        ]);

        $washerUser = User::create([
            'name'     => 'Ramesh Washer ' . $suffix,
            'email'    => 'washer-' . $suffix . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'washer',
            'status'   => 'active',
        ]);

        $washer = Washer::create([
            'user_id'       => $washerUser->id,
            'franchisee_id' => $franchisee->id,
            'status'        => 'active',
        ]);

        $customer = User::create([
            'name'     => 'Customer One ' . $suffix,
            'email'    => 'cust-' . $suffix . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'customer',
            'status'   => 'active',
            'address'  => '123 Main St',
        ]);

        $vehicle = Vehicle::create([
            'customer_id'  => $customer->id,
            'vehicle_type' => 'sedan',
            'make_model'   => 'Honda City',
            'plate_number' => 'MH01AB1234',
        ]);

        $outletManager = User::create([
            'name'          => 'Test Outlet Manager ' . $suffix,
            'email'         => 'outlet-' . $suffix . '@carwash.com',
            'password'      => Hash::make('password'),
            'role'          => 'outlet_manager',
            'franchisee_id' => $franchisee->id,
            'status'        => 'active',
        ]);

        return compact(
            'outletCat',
            'carwashCat',
            'outletPkg',
            'outletAddon',
            'regularPkg',
            'franchisee',
            'washer',
            'customer',
            'vehicle',
            'outletManager'
        );
    }

    public function test_seeded_outlet_manager_can_login_with_password(): void
    {
        $seeded = User::where('email', 'outlet@carwash.com')->first();
        $this->assertNotNull($seeded, 'Default outlet@carwash.com user should exist.');
        $this->assertEquals('outlet_manager', $seeded->role);

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'outlet@carwash.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.role', 'outlet_manager');
    }

    public function test_outlet_manager_sees_only_outlet_services_and_can_only_create_outlet_washes(): void
    {
        $data = $this->seedCatalogAndActors();
        $this->actingAs($data['outletManager'], 'sanctum');

        $servicesRes = $this->getJson('/api/outlet-manager/services');
        $servicesRes->assertOk();
        $serviceIds = collect($servicesRes->json())->pluck('id')->all();

        $this->assertContains($data['outletPkg']->id, $serviceIds);
        $this->assertNotContains($data['outletAddon']->id, $serviceIds);
        $this->assertNotContains($data['regularPkg']->id, $serviceIds);

        // Reject creating non-outlet wash
        $badRes = $this->postJson('/api/outlet-manager/orders', [
            'customer_id'    => $data['customer']->id,
            'vehicle_id'     => $data['vehicle']->id,
            'package_id'     => $data['regularPkg']->id,
            'franchisee_id'  => $data['franchisee']->id,
            'booking_date'   => now()->addDay()->toDateString(),
            'slot_time'      => '09:00 AM - 11:00 AM',
            'total_price'    => 350,
            'payment_status' => 'unpaid',
        ]);
        $badRes->assertStatus(422);

        // Allow creating outlet wash
        $okRes = $this->postJson('/api/outlet-manager/orders', [
            'customer_id'    => $data['customer']->id,
            'vehicle_id'     => $data['vehicle']->id,
            'package_id'     => $data['outletPkg']->id,
            'franchisee_id'  => $data['franchisee']->id,
            'washer_id'      => $data['washer']->id,
            'booking_date'   => now()->addDay()->toDateString(),
            'slot_time'      => '09:00 AM - 11:00 AM',
            'total_price'    => 500,
            'payment_status' => 'paid',
        ]);
        $okRes->assertCreated()
            ->assertJsonPath('booking.package_id', $data['outletPkg']->id)
            ->assertJsonPath('booking.status', 'assigned');
    }

    public function test_outlet_manager_can_assign_up_to_two_washes_at_a_time(): void
    {
        $data = $this->seedCatalogAndActors();
        $this->actingAs($data['outletManager'], 'sanctum');

        $createOutletBooking = fn () => Booking::create([
            'customer_id'    => $data['customer']->id,
            'vehicle_id'     => $data['vehicle']->id,
            'package_id'     => $data['outletPkg']->id,
            'booking_date'   => now()->addDay()->toDateString(),
            'slot_time'      => '11:00 AM - 01:00 PM',
            'total_price'    => 500,
            'payment_status' => 'paid',
            'payment_method' => 'manual',
            'status'         => 'pending',
        ]);

        $b1 = $createOutletBooking();
        $b2 = $createOutletBooking();
        $b3 = $createOutletBooking();

        // Attempting to assign 3 washes at once must fail
        $tooManyRes = $this->postJson('/api/outlet-manager/orders/assign', [
            'booking_ids'   => [$b1->id, $b2->id, $b3->id],
            'franchisee_id' => $data['franchisee']->id,
            'washer_id'     => $data['washer']->id,
        ]);
        $tooManyRes->assertStatus(422);

        // Assigning 2 washes at a time succeeds
        $okRes = $this->postJson('/api/outlet-manager/orders/assign', [
            'booking_ids'   => [$b1->id, $b2->id],
            'franchisee_id' => $data['franchisee']->id,
            'washer_id'     => $data['washer']->id,
        ]);
        $okRes->assertOk();

        $this->assertDatabaseHas('bookings', [
            'id'            => $b1->id,
            'franchisee_id' => $data['franchisee']->id,
            'washer_id'     => $data['washer']->id,
            'status'        => 'assigned',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id'            => $b2->id,
            'franchisee_id' => $data['franchisee']->id,
            'washer_id'     => $data['washer']->id,
            'status'        => 'assigned',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id'     => $b3->id,
            'status' => 'pending',
        ]);
    }

    public function test_non_outlet_manager_cannot_access_outlet_manager_endpoints(): void
    {
        $data = $this->seedCatalogAndActors();
        $this->actingAs($data['customer'], 'sanctum');

        $this->getJson('/api/outlet-manager/services')->assertStatus(403);
    }
}
