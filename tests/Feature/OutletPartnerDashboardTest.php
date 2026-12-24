<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Expense;
use App\Models\Franchisee;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OutletPartnerDashboardTest extends TestCase
{
    use DatabaseTransactions;

    private function seedEnvironment(): array
    {
        $suffix = uniqid();

        $outletCat = ServiceCategory::create([
            'name'   => 'Outlet',
            'slug'   => 'outlet-partner-' . $suffix,
            'status' => 'active',
        ]);

        $outletPkg = ServicePackage::create([
            'category_id'     => $outletCat->id,
            'name'            => 'Outlet Ceramic Wash ' . $suffix,
            'description'     => 'Ceramic studio wash',
            'vehicle_type'    => 'sedan',
            'price'           => 1000,
            'frequency_days'  => 1,
            'max_bookings'    => 1,
            'is_addon'        => false,
            'is_subscription' => false,
        ]);

        $owner = User::create([
            'name'     => 'Outlet Owner ' . $suffix,
            'email'    => 'owner_' . $suffix . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'franchisee',
            'status'   => 'active',
        ]);

        $center = Franchisee::create([
            'user_id'            => $owner->id,
            'center_name'        => 'Outlet Hub ' . $suffix,
            'address'            => 'Model Town',
            'city'               => 'Jalandhar',
            'royalty_percentage' => 0,
            'status'             => 'active',
        ]);

        $otherCenter = Franchisee::create([
            'user_id'            => $owner->id,
            'center_name'        => 'Other Hub ' . $suffix,
            'address'            => 'Civil Lines',
            'city'               => 'Ludhiana',
            'royalty_percentage' => 0,
            'status'             => 'active',
        ]);

        $outletManager = User::create([
            'name'          => 'Outlet Partner ' . $suffix,
            'email'         => 'op_' . $suffix . '@carwash.com',
            'password'      => Hash::make('password'),
            'role'          => 'outlet_manager',
            'franchisee_id' => $center->id,
            'outlet_status' => 'active',
            'status'        => 'active',
        ]);

        $admin = User::create([
            'name'     => 'Admin Viewer ' . $suffix,
            'email'    => 'admin_v_' . $suffix . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $superAdmin = User::create([
            'name'     => 'Super Admin ' . $suffix,
            'email'    => 'sa_op_' . $suffix . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'super_admin',
            'status'   => 'active',
        ]);

        return compact('outletPkg', 'center', 'otherCenter', 'outletManager', 'admin', 'superAdmin');
    }

    public function test_booking_permissions_between_outlet_partner_admin_and_super_admin(): void
    {
        $env = $this->seedEnvironment();

        $customer = User::create([
            'name'     => 'Walkin Cust',
            'email'    => 'walkin_' . uniqid() . '@carwash.com',
            'phone'    => '9876543210',
            'password' => Hash::make('password'),
            'role'     => 'customer',
            'status'   => 'active',
        ]);

        $vehicle = Vehicle::create([
            'customer_id'  => $customer->id,
            'vehicle_type' => 'sedan',
            'make_model'   => 'Hyundai Verna',
            'plate_number' => 'PB08AB1234',
        ]);

        // 1. Outlet manager creates booking
        $this->actingAs($env['outletManager'], 'sanctum');
        $createRes = $this->postJson('/api/outlet-manager/orders', [
            'customer_id'    => $customer->id,
            'vehicle_id'     => $vehicle->id,
            'package_id'     => $env['outletPkg']->id,
            'franchisee_id'  => $env['center']->id,
            'booking_date'   => now()->addDay()->toDateString(),
            'slot_time'      => '09:00 AM - 11:00 AM',
            'total_price'    => 1000,
            'payment_status' => 'unpaid',
        ]);
        $createRes->assertCreated();
        $bookingId = $createRes->json('booking.id');

        // 2. Admin can only view bookings, cannot modify
        $this->actingAs($env['admin'], 'sanctum');
        $adminList = $this->getJson('/api/admin/orders');
        $adminList->assertOk();
        $this->assertContains($bookingId, collect($adminList->json())->pluck('id')->all());

        $adminEdit = $this->putJson("/api/admin/orders/{$bookingId}", ['status' => 'completed']);
        $adminEdit->assertStatus(403);

        // 3. Super Admin has all rights (can view and modify)
        $this->actingAs($env['superAdmin'], 'sanctum');
        $saList = $this->getJson('/api/super-admin/orders');
        $saList->assertOk();
        $this->assertContains($bookingId, collect($saList->json())->pluck('id')->all());

        $saEdit = $this->putJson("/api/admin/orders/{$bookingId}", ['total_price' => 1200, 'status' => 'ongoing']);
        $saEdit->assertOk()
            ->assertJsonPath('booking.status', 'ongoing');
    }

    public function test_outlet_partner_customer_expense_inventory_staff_reports_and_billing(): void
    {
        $env = $this->seedEnvironment();
        $this->actingAs($env['outletManager'], 'sanctum');

        // 1. Customer Management
        $custRes = $this->postJson('/api/outlet-manager/customers', [
            'name'         => 'Gurpreet Singh',
            'phone'        => '9876500001',
            'email'        => 'gurpreet_' . uniqid() . '@carwash.com',
            'address'      => 'Model Town, Jalandhar',
            'vehicle_type' => 'suv',
            'make_model'   => 'Toyota Fortuner',
            'plate_number' => 'PB08XY9999',
        ]);
        $custRes->assertCreated();
        $customerId = $custRes->json('customer.id');
        $vehicleId = $custRes->json('customer.vehicles.0.id');

        $this->putJson("/api/outlet-manager/customers/{$customerId}", [
            'name'    => 'Gurpreet Singh Gill',
            'phone'   => '9876500002',
            'email'   => $custRes->json('customer.email'),
            'address' => 'Urban Estate, Jalandhar',
        ])->assertOk()->assertJsonPath('customer.name', 'Gurpreet Singh Gill');

        // 2. Staff Management (with Washer account enabled)
        $staffRes = $this->postJson('/api/outlet-manager/staff', [
            'name'                  => 'Suresh Washer',
            'phone'                 => '9811122233',
            'email'                 => 'suresh_' . uniqid() . '@carwash.com',
            'role_title'            => 'washer',
            'salary'                => 15000,
            'joining_date'          => '2026-12-01',
            'status'                => 'active',
            'enable_washer_account' => true,
            'password'              => 'password123',
        ]);
        $staffRes->assertCreated();
        $staffId = $staffRes->json('staff.id');
        $washerId = $staffRes->json('staff.washer_id');
        $this->assertNotNull($washerId);

        // Linked washer appears in /washers for booking assignment
        $washersList = $this->getJson('/api/outlet-manager/washers')->assertOk();
        $this->assertContains($washerId, collect($washersList->json())->pluck('id')->all());

        // 3. Inventory Management + Stock Adjustment
        $invRes = $this->postJson('/api/outlet-manager/inventory', [
            'item_name'       => 'Snow Foam Shampoo',
            'sku'             => 'SF-100',
            'category'        => 'chemicals',
            'quantity'        => 10,
            'unit'            => 'liters',
            'min_stock_level' => 5,
            'unit_cost'       => 350,
            'supplier_name'   => 'AutoChem India',
        ]);
        $invRes->assertCreated();
        $invId = $invRes->json('item.id');

        $this->postJson("/api/outlet-manager/inventory/{$invId}/adjust", [
            'type'   => 'out',
            'amount' => 7,
        ])->assertOk()->assertJsonPath('item.quantity', 3);

        // Low stock filter should include item (3 <= 5)
        $lowRes = $this->getJson('/api/outlet-manager/inventory?low_stock=1')->assertOk();
        $this->assertContains($invId, collect($lowRes->json())->pluck('id')->all());

        // Over-consumption is rejected
        $this->postJson("/api/outlet-manager/inventory/{$invId}/adjust", [
            'type'   => 'out',
            'amount' => 10,
        ])->assertStatus(422);

        // 4. Expense Management (isolated to own center)
        $otherExpense = Expense::create([
            'franchisee_id' => $env['otherCenter']->id,
            'category'      => 'rent',
            'amount'        => 5000,
            'expense_date'  => now()->toDateString(),
        ]);

        $expRes = $this->postJson('/api/outlet-manager/expenses', [
            'category'     => 'chemical',
            'amount'       => 1200,
            'expense_date' => now()->toDateString(),
            'description'  => 'Shampoo & wax refill',
        ]);
        $expRes->assertCreated();
        $expId = $expRes->json('expense.id');

        $this->putJson("/api/outlet-manager/expenses/{$expId}", [
            'category'     => 'chemical',
            'amount'       => 1500,
            'expense_date' => now()->toDateString(),
            'description'  => 'Updated invoice',
        ])->assertOk()->assertJsonPath('expense.amount', '1500.00');

        // Cannot delete other center's expense
        $this->deleteJson("/api/outlet-manager/expenses/{$otherExpense->id}")->assertStatus(404);

        // 5. Create Booking + Billing Collection + Reports
        $bookingRes = $this->postJson('/api/outlet-manager/orders', [
            'customer_id'    => $customerId,
            'vehicle_id'     => $vehicleId,
            'package_id'     => $env['outletPkg']->id,
            'franchisee_id'  => $env['center']->id,
            'washer_id'      => $washerId,
            'booking_date'   => now()->toDateString(),
            'slot_time'      => '11:00 AM - 01:00 PM',
            'total_price'    => 1000,
            'payment_status' => 'unpaid',
        ]);
        $bookingRes->assertCreated();
        $bookingId = $bookingRes->json('booking.id');

        // Partial billing collection (400)
        $this->postJson("/api/outlet-manager/billing/{$bookingId}/collect", [
            'amount'         => 400,
            'payment_method' => 'upi',
        ])->assertOk()
            ->assertJsonPath('booking.payment_status', 'partially_paid');

        // Full settlement (remaining 600)
        $this->postJson("/api/outlet-manager/billing/{$bookingId}/collect", [
            'mark_paid'      => true,
            'payment_method' => 'cash',
        ])->assertOk()
            ->assertJsonPath('booking.payment_status', 'paid');

        $billingRes = $this->getJson('/api/outlet-manager/billing')->assertOk();
        $this->assertEquals(1000, $billingRes->json('summary.total_billed'));
        $this->assertEquals(1000, $billingRes->json('summary.total_collected'));
        $this->assertEquals(0, $billingRes->json('summary.total_pending'));

        // Reports with custom filters
        $reportRes = $this->getJson('/api/outlet-manager/reports?payment_status=paid&expense_category=chemical')->assertOk();
        $this->assertEquals(1000, $reportRes->json('collected_amount'));
        $this->assertEquals(1500, $reportRes->json('total_expenses'));
        $this->assertEquals(-500, $reportRes->json('net_profit'));

        // Dashboard endpoint
        $dashRes = $this->getJson('/api/outlet-manager/dashboard')->assertOk();
        $this->assertEquals(1, $dashRes->json('total_bookings'));
        $this->assertEquals(1, $dashRes->json('low_stock_count'));
        $this->assertEquals(1, $dashRes->json('active_staff_count'));

        // Cleanup updates
        $this->deleteJson("/api/outlet-manager/staff/{$staffId}")->assertOk();
        $this->deleteJson("/api/outlet-manager/inventory/{$invId}")->assertOk();
        $this->deleteJson("/api/outlet-manager/expenses/{$expId}")->assertOk();
    }

    public function test_outlet_manager_sees_only_their_own_outlet_customers_not_doorstep_or_other_outlets(): void
    {
        $env = $this->seedEnvironment();

        $doorstepCat = ServiceCategory::create([
            'name'   => 'Carwash',
            'slug'   => 'carwash-iso-' . uniqid(),
            'status' => 'active',
        ]);
        $doorstepPkg = ServicePackage::create([
            'category_id'     => $doorstepCat->id,
            'name'            => 'Doorstep Foam ' . uniqid(),
            'description'     => 'Doorstep',
            'vehicle_type'    => 'sedan',
            'price'           => 400,
            'frequency_days'  => 1,
            'max_bookings'    => 1,
            'is_addon'        => false,
            'is_subscription' => false,
        ]);

        // 1. Doorstep customer (no outlet link, doorstep booking on another center + even doorstep booking)
        $doorstepCustomer = User::create([
            'name'     => 'Doorstep Only Cust',
            'email'    => 'doorstep_cust_' . uniqid() . '@carwash.com',
            'phone'    => '9990001111',
            'password' => Hash::make('password'),
            'role'     => 'customer',
            'status'   => 'active',
        ]);
        $doorstepVehicle = Vehicle::create([
            'customer_id'  => $doorstepCustomer->id,
            'vehicle_type' => 'sedan',
            'make_model'   => 'Maruti Ciaz',
        ]);
        Booking::create([
            'customer_id'    => $doorstepCustomer->id,
            'vehicle_id'     => $doorstepVehicle->id,
            'package_id'     => $doorstepPkg->id,
            'franchisee_id'  => $env['otherCenter']->id,
            'booking_date'   => now()->toDateString(),
            'slot_time'      => '09:00 AM - 11:00 AM',
            'total_price'    => 400,
            'payment_status' => 'paid',
            'payment_method' => 'online',
            'status'         => 'completed',
        ]);

        // 2. Customer belonging to ANOTHER outlet
        $otherOutletCustomer = User::create([
            'name'          => 'Other Outlet Cust',
            'email'         => 'other_outlet_cust_' . uniqid() . '@carwash.com',
            'phone'         => '9990002222',
            'password'      => Hash::make('password'),
            'role'          => 'customer',
            'franchisee_id' => $env['otherCenter']->id,
            'status'        => 'active',
        ]);

        // 3. Customer created by THIS outlet manager
        $this->actingAs($env['outletManager'], 'sanctum');
        $ownRes = $this->postJson('/api/outlet-manager/customers', [
            'name'  => 'My Outlet Cust',
            'phone' => '9990003333',
            'email' => 'my_outlet_cust_' . uniqid() . '@carwash.com',
        ])->assertCreated();
        $ownCustId = $ownRes->json('customer.id');

        // 4. Existing customer who booked an outlet wash at THIS outlet
        $visitedCust = User::create([
            'name'     => 'Visited Outlet Cust',
            'email'    => 'visited_cust_' . uniqid() . '@carwash.com',
            'phone'    => '9990004444',
            'password' => Hash::make('password'),
            'role'     => 'customer',
            'status'   => 'active',
        ]);
        $visitedVehicle = Vehicle::create([
            'customer_id'  => $visitedCust->id,
            'vehicle_type' => 'sedan',
            'make_model'   => 'Hyundai i20',
        ]);
        Booking::create([
            'customer_id'    => $visitedCust->id,
            'vehicle_id'     => $visitedVehicle->id,
            'package_id'     => $env['outletPkg']->id,
            'franchisee_id'  => $env['center']->id,
            'booking_date'   => now()->toDateString(),
            'slot_time'      => '11:00 AM - 01:00 PM',
            'total_price'    => 1000,
            'payment_status' => 'paid',
            'payment_method' => 'manual',
            'status'         => 'completed',
        ]);

        $listRes = $this->getJson('/api/outlet-manager/customers')->assertOk();
        $ids = collect($listRes->json())->pluck('id')->all();

        $this->assertContains($ownCustId, $ids);
        $this->assertContains($visitedCust->id, $ids);
        $this->assertNotContains($doorstepCustomer->id, $ids);
        $this->assertNotContains($otherOutletCustomer->id, $ids);

        // Viewing or updating doorstep / other outlet customer must be forbidden (403)
        $this->getJson("/api/outlet-manager/customers/{$doorstepCustomer->id}")->assertStatus(403);
        $this->getJson("/api/outlet-manager/customers/{$otherOutletCustomer->id}")->assertStatus(403);
        $this->putJson("/api/outlet-manager/customers/{$doorstepCustomer->id}", [
            'name'  => 'Hacked',
            'phone' => '1234567890',
            'email' => $doorstepCustomer->email,
        ])->assertStatus(403);
        $this->postJson("/api/outlet-manager/customers/{$doorstepCustomer->id}/vehicles", [
            'vehicle_type' => 'sedan',
            'make_model'   => 'Test Car',
        ])->assertStatus(403);
    }
}
