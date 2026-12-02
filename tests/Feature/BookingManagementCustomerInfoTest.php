<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Franchisee;
use App\Models\ServicePackage;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Washer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BookingManagementCustomerInfoTest extends TestCase
{
    use DatabaseTransactions;

    protected User $customer;
    protected User $superAdmin;
    protected User $admin;
    protected User $franchiseeUser;
    protected Franchisee $franchisee;
    protected User $washerUser;
    protected Washer $washer;
    protected Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'name'     => 'Mohit Sani',
            'email'    => 'mohit_' . uniqid() . '@example.com',
            'phone'    => '9876543210',
            'address'  => 'House 42, VIP Colony, Jharkhand',
            'password' => bcrypt('password'),
            'role'     => 'customer',
        ]);

        $this->superAdmin = User::create([
            'name'     => 'Super Admin',
            'email'    => 'superadmin_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'super_admin',
        ]);

        $this->admin = User::create([
            'name'     => 'Admin User',
            'email'    => 'admin_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);

        $this->franchiseeUser = User::create([
            'name'     => 'Franchisee Owner',
            'email'    => 'franchisee_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'franchisee',
        ]);

        $this->franchisee = Franchisee::create([
            'user_id'            => $this->franchiseeUser->id,
            'center_name'        => 'VIP Colony Jharkhand',
            'city'               => 'Ranchi',
            'address'            => 'VIP Colony',
            'phone'              => '9123456789',
            'royalty_percentage' => 10.00,
            'status'             => 'active',
        ]);

        $this->washerUser = User::create([
            'name'     => 'Washer Tech',
            'email'    => 'washer_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'washer',
        ]);

        $this->washer = Washer::create([
            'user_id'       => $this->washerUser->id,
            'franchisee_id' => $this->franchisee->id,
            'status'        => 'active',
        ]);

        $vehicle = Vehicle::create([
            'customer_id'  => $this->customer->id,
            'make_model'   => 'Toyota Glanza',
            'vehicle_type' => 'hatchback',
            'plate_number' => 'JH01DX7765',
        ]);

        $package = ServicePackage::create([
            'name'             => 'Happywash',
            'vehicle_type'     => 'hatchback',
            'price'            => 330.00,
            'duration_minutes' => 45,
            'description'      => 'Full exterior and interior wash',
            'status'           => 'active',
        ]);

        $this->booking = Booking::create([
            'customer_id'    => $this->customer->id,
            'vehicle_id'     => $vehicle->id,
            'franchisee_id'  => $this->franchisee->id,
            'washer_id'      => $this->washer->id,
            'package_id'     => $package->id,
            'booking_date'   => now()->format('Y-m-d'),
            'slot_time'      => '03:00 PM - 05:00 PM',
            'address'        => 'Booking Specific Address, Sector 5, Ranchi',
            'status'         => 'assigned',
            'payment_status' => 'partially_paid',
            'payment_method' => 'online',
            'total_price'    => 330.00,
            'paid_amount'    => 99.00,
        ]);
    }

    public function test_super_admin_orders_include_customer_phone_email_and_address(): void
    {
        $this->actingAs($this->superAdmin, 'sanctum');

        $response = $this->getJson('/api/super-admin/orders');
        $response->assertStatus(200);

        $order = collect($response->json())->firstWhere('id', $this->booking->id);
        $this->assertNotNull($order);
        $this->assertEquals('9876543210', $order['customer']['phone']);
        $this->assertEquals($this->customer->email, $order['customer']['email']);
        $this->assertEquals('House 42, VIP Colony, Jharkhand', $order['customer']['address']);
        $this->assertEquals('Booking Specific Address, Sector 5, Ranchi', $order['address']);
    }

    public function test_admin_orders_include_customer_phone_email_and_address(): void
    {
        $this->actingAs($this->admin, 'sanctum');

        $response = $this->getJson('/api/admin/orders');
        $response->assertStatus(200);

        $order = collect($response->json())->firstWhere('id', $this->booking->id);
        $this->assertNotNull($order);
        $this->assertEquals('9876543210', $order['customer']['phone']);
        $this->assertEquals($this->customer->email, $order['customer']['email']);
        $this->assertEquals('House 42, VIP Colony, Jharkhand', $order['customer']['address']);
        $this->assertEquals('Booking Specific Address, Sector 5, Ranchi', $order['address']);
    }

    public function test_franchisee_orders_include_customer_phone_email_and_address(): void
    {
        $this->actingAs($this->franchiseeUser, 'sanctum');

        $response = $this->getJson('/api/franchisee/orders');
        $response->assertStatus(200);

        $order = collect($response->json())->firstWhere('id', $this->booking->id);
        $this->assertNotNull($order);
        $this->assertEquals('9876543210', $order['customer']['phone']);
        $this->assertEquals($this->customer->email, $order['customer']['email']);
        $this->assertEquals('House 42, VIP Colony, Jharkhand', $order['customer']['address']);
        $this->assertEquals('Booking Specific Address, Sector 5, Ranchi', $order['address']);
    }

    public function test_washer_tasks_and_dashboard_include_customer_phone_and_address(): void
    {
        $this->actingAs($this->washerUser, 'sanctum');

        $tasksResponse = $this->getJson('/api/washer/tasks');
        $tasksResponse->assertStatus(200);
        $task = collect($tasksResponse->json())->firstWhere('id', $this->booking->id);
        $this->assertNotNull($task);
        $this->assertEquals('9876543210', $task['customer']['phone']);
        $this->assertEquals('House 42, VIP Colony, Jharkhand', $task['customer']['address']);
        $this->assertEquals('Booking Specific Address, Sector 5, Ranchi', $task['address']);

        $dashResponse = $this->getJson('/api/washer/dashboard');
        $dashResponse->assertStatus(200);
        $recent = collect($dashResponse->json('recent_tasks'))->firstWhere('id', $this->booking->id);
        $this->assertNotNull($recent);
        $this->assertEquals('9876543210', $recent['customer']['phone']);
        $this->assertEquals('House 42, VIP Colony, Jharkhand', $recent['customer']['address']);
        $this->assertEquals('Booking Specific Address, Sector 5, Ranchi', $recent['address']);
    }
}
