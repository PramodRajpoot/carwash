<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Franchisee;
use App\Models\ServicePackage;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BookingManagementPaymentBreakdownTest extends TestCase
{
    use DatabaseTransactions;

    protected User $customer;
    protected User $superAdmin;
    protected User $admin;
    protected User $franchiseeUser;
    protected Franchisee $franchisee;
    protected Vehicle $vehicle;
    protected ServicePackage $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'name'     => 'Test Customer',
            'email'    => 'cust_' . uniqid() . '@example.com',
            'phone'    => '9876543210',
            'password' => bcrypt('password'),
            'role'     => 'customer',
        ]);

        $this->superAdmin = User::create([
            'name'     => 'Super Admin',
            'email'    => 'sa_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'super_admin',
        ]);

        $this->admin = User::create([
            'name'     => 'Admin User',
            'email'    => 'adm_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);

        $this->franchiseeUser = User::create([
            'name'     => 'Franchisee Owner',
            'email'    => 'fran_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'franchisee',
        ]);

        $this->franchisee = Franchisee::create([
            'user_id'            => $this->franchiseeUser->id,
            'center_name'        => 'Test Center',
            'city'               => 'Delhi',
            'address'            => 'Sector 10',
            'phone'              => '9123456789',
            'royalty_percentage' => 10.00,
            'status'             => 'active',
        ]);

        $this->vehicle = Vehicle::create([
            'customer_id'  => $this->customer->id,
            'make_model'   => 'Honda City',
            'vehicle_type' => 'sedan',
            'plate_number' => 'DL01AB1234',
        ]);

        $this->package = ServicePackage::create([
            'name'             => 'Foam Wash',
            'vehicle_type'     => 'sedan',
            'price'            => 500.00,
            'duration_minutes' => 45,
            'description'      => 'Full foam wash',
            'status'           => 'active',
        ]);
    }

    public function test_admin_superadmin_and_franchisee_receive_advance_paid_and_rest_amount(): void
    {
        $partialBooking = Booking::create([
            'customer_id'    => $this->customer->id,
            'vehicle_id'     => $this->vehicle->id,
            'franchisee_id'  => $this->franchisee->id,
            'package_id'     => $this->package->id,
            'booking_date'   => now()->format('Y-m-d'),
            'slot_time'      => '09:00 AM - 11:00 AM',
            'address'        => 'Test Address',
            'status'         => 'assigned',
            'payment_status' => 'partially_paid',
            'payment_method' => 'cod',
            'payment_type'   => 'partial',
            'advance_amount' => 99.00,
            'paid_amount'    => 99.00,
            'total_price'    => 590.00,
        ]);

        $unpaidManualBooking = Booking::create([
            'customer_id'    => $this->customer->id,
            'vehicle_id'     => $this->vehicle->id,
            'franchisee_id'  => $this->franchisee->id,
            'package_id'     => $this->package->id,
            'booking_date'   => now()->format('Y-m-d'),
            'slot_time'      => '11:00 AM - 01:00 PM',
            'address'        => 'Test Address',
            'status'         => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'manual',
            'payment_type'   => 'full',
            'advance_amount' => 590.00,
            'paid_amount'    => 0.00,
            'total_price'    => 590.00,
        ]);

        $paidBooking = Booking::create([
            'customer_id'    => $this->customer->id,
            'vehicle_id'     => $this->vehicle->id,
            'franchisee_id'  => $this->franchisee->id,
            'package_id'     => $this->package->id,
            'booking_date'   => now()->format('Y-m-d'),
            'slot_time'      => '01:00 PM - 03:00 PM',
            'address'        => 'Test Address',
            'status'         => 'assigned',
            'payment_status' => 'paid',
            'payment_method' => 'online',
            'payment_type'   => 'full',
            'advance_amount' => 590.00,
            'paid_amount'    => 590.00,
            'total_price'    => 590.00,
        ]);

        $endpoints = [
            [$this->admin, '/api/admin/orders'],
            [$this->superAdmin, '/api/super-admin/orders'],
            [$this->franchiseeUser, '/api/franchisee/orders'],
        ];

        foreach ($endpoints as [$actor, $endpoint]) {
            $this->actingAs($actor, 'sanctum');
            $response = $this->getJson($endpoint);
            $response->assertStatus(200);

            $orders = collect($response->json());

            $partial = $orders->firstWhere('id', $partialBooking->id);
            $this->assertNotNull($partial);
            $this->assertEquals(99.0, (float) $partial['advance_paid']);
            $this->assertEquals(491.0, (float) $partial['rest_amount']);

            $unpaid = $orders->firstWhere('id', $unpaidManualBooking->id);
            $this->assertNotNull($unpaid);
            $this->assertEquals(0.0, (float) $unpaid['advance_paid']);
            $this->assertEquals(590.0, (float) $unpaid['rest_amount']);

            $paid = $orders->firstWhere('id', $paidBooking->id);
            $this->assertNotNull($paid);
            $this->assertEquals(590.0, (float) $paid['advance_paid']);
            $this->assertEquals(0.0, (float) $paid['rest_amount']);
        }
    }

    public function test_updating_payment_status_updates_advance_paid_and_rest_amount(): void
    {
        $booking = Booking::create([
            'customer_id'    => $this->customer->id,
            'vehicle_id'     => $this->vehicle->id,
            'franchisee_id'  => $this->franchisee->id,
            'package_id'     => $this->package->id,
            'booking_date'   => now()->format('Y-m-d'),
            'slot_time'      => '03:00 PM - 05:00 PM',
            'address'        => 'Test Address',
            'status'         => 'assigned',
            'payment_status' => 'partially_paid',
            'payment_method' => 'cod',
            'payment_type'   => 'partial',
            'advance_amount' => 99.00,
            'paid_amount'    => 99.00,
            'total_price'    => 590.00,
        ]);

        // Franchisee marks booking as paid after collecting remaining ₹491
        $this->actingAs($this->franchiseeUser, 'sanctum');
        $res = $this->putJson("/api/franchisee/orders/{$booking->id}/status", [
            'status'         => 'ongoing',
            'payment_status' => 'paid',
        ]);
        $res->assertStatus(200);

        $booking->refresh();
        $this->assertEquals(590.0, (float) $booking->paid_amount);
        $this->assertEquals(590.0, (float) $booking->advance_paid);
        $this->assertEquals(0.0, (float) $booking->rest_amount);

        // Admin switches payment_status back to unpaid
        $this->actingAs($this->admin, 'sanctum');
        $adminRes = $this->putJson("/api/admin/orders/{$booking->id}", [
            'payment_status' => 'unpaid',
        ]);
        $adminRes->assertStatus(200);

        $booking->refresh();
        $this->assertEquals(0.0, (float) $booking->paid_amount);
        $this->assertEquals(0.0, (float) $booking->advance_paid);
        $this->assertEquals(590.0, (float) $booking->rest_amount);
    }
}
