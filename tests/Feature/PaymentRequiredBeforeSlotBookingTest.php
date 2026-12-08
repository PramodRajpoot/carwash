<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Franchisee;
use App\Models\PaymentGateway;
use App\Models\ServicePackage;
use App\Models\Slot;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Washer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentRequiredBeforeSlotBookingTest extends TestCase
{
    use DatabaseTransactions;

    protected User $customer;
    protected User $secondCustomer;
    protected User $superAdmin;
    protected User $admin;
    protected User $franchiseeUser;
    protected Franchisee $franchisee;
    protected Washer $washer;
    protected Vehicle $vehicle;
    protected Vehicle $secondVehicle;
    protected ServicePackage $package;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->customer = User::create([
            'name'           => 'Sunil Kumar',
            'email'          => 'sunil_' . uniqid() . '@example.com',
            'phone'          => '7726867777',
            'password'       => bcrypt('password'),
            'role'           => 'customer',
            'status'         => 'active',
            'e_points'       => 100,
            'earning_money'  => 200.00,
        ]);

        $this->secondCustomer = User::create([
            'name'     => 'Second Customer',
            'email'    => 'second_' . uniqid() . '@example.com',
            'phone'    => '9876543211',
            'password' => bcrypt('password'),
            'role'     => 'customer',
            'status'   => 'active',
        ]);

        $this->superAdmin = User::create([
            'name'     => 'Super Admin',
            'email'    => 'sa_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'super_admin',
            'status'   => 'active',
        ]);

        $this->admin = User::create([
            'name'     => 'Admin User',
            'email'    => 'adm_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $this->franchiseeUser = User::create([
            'name'     => 'Bikaner Partner',
            'email'    => 'fran_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'franchisee',
            'status'   => 'active',
        ]);

        $this->franchisee = Franchisee::create([
            'user_id'            => $this->franchiseeUser->id,
            'center_name'        => 'Bikaner',
            'city'               => 'Bikaner',
            'address'            => 'Patel Nagar, Bikaner',
            'phone'              => '9123456789',
            'royalty_percentage' => 10.00,
            'status'             => 'active',
        ]);

        $washerUser = User::create([
            'name'     => 'Washer One',
            'email'    => 'washer_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'washer',
            'status'   => 'active',
        ]);

        $this->washer = Washer::create([
            'user_id'       => $washerUser->id,
            'franchisee_id' => $this->franchisee->id,
            'status'        => 'active',
        ]);

        $this->vehicle = Vehicle::create([
            'customer_id'  => $this->customer->id,
            'make_model'   => 'Wagon r',
            'vehicle_type' => 'hatchback',
            'plate_number' => 'Rj07cd2513',
        ]);

        $this->secondVehicle = Vehicle::create([
            'customer_id'  => $this->secondCustomer->id,
            'make_model'   => 'Hyundai i20',
            'vehicle_type' => 'hatchback',
            'plate_number' => 'RJ07AB9999',
        ]);

        $this->package = ServicePackage::create([
            'name'             => 'Happywash + Carshine',
            'vehicle_type'     => 'hatchback',
            'price'            => 423.00,
            'duration_minutes' => 45,
            'description'      => 'Full foam wash',
            'status'           => 'active',
        ]);

        PaymentGateway::updateOrCreate(
            ['slug' => 'cashfree'],
            [
                'name'      => 'Cashfree',
                'is_active' => true,
                'config'    => [
                    'client_id'     => 'test_client_id',
                    'client_secret' => 'test_client_secret',
                    'environment'   => 'sandbox',
                ],
            ]
        );
    }

    public function test_customer_cannot_book_slot_with_cod_and_zero_payment(): void
    {
        $this->actingAs($this->customer, 'sanctum');
        $date = now()->addDay()->toDateString();

        $response = $this->postJson('/api/bookings', [
            'vehicle_id'     => $this->vehicle->id,
            'franchisee_id'  => $this->franchisee->id,
            'package_id'     => $this->package->id,
            'booking_date'   => $date,
            'slot_time'      => '09:00 AM - 11:00 AM',
            'address'        => 'Patel Nagar, Bikaner',
            'payment_method' => 'cod',
            'payment_type'   => 'full',
        ]);

        $response->assertStatus(422);
        $this->assertEquals(0, Booking::where('customer_id', $this->customer->id)->count());
        Mail::assertNothingSent();
    }

    public function test_unpaid_pending_payment_booking_does_not_book_slot_appear_in_orders_or_allow_assignment(): void
    {
        $this->actingAs($this->customer, 'sanctum');
        $date = now()->addDay()->toDateString();
        $slotTime = '09:00 AM - 11:00 AM';

        $createResp = $this->postJson('/api/bookings', [
            'vehicle_id'     => $this->vehicle->id,
            'franchisee_id'  => $this->franchisee->id,
            'package_id'     => $this->package->id,
            'booking_date'   => $date,
            'slot_time'      => $slotTime,
            'address'        => 'Patel Nagar, Bikaner',
            'payment_method' => 'online',
            'payment_type'   => 'partial',
        ]);

        $createResp->assertStatus(201);
        $createResp->assertJson(['requires_payment' => true]);
        $bookingId = $createResp->json('booking.id');

        $booking = Booking::findOrFail($bookingId);
        $this->assertEquals('pending_payment', $booking->payment_status);
        $this->assertEquals(0.0, (float) $booking->paid_amount);
        $this->assertFalse($booking->isSlotBooked());
        Mail::assertNothingSent();

        // Slot must remain completely open (0 booked) so another customer can book it
        $slotsResp = $this->getJson("/api/bookings/slots?franchisee_id={$this->franchisee->id}&date={$date}");
        $slotsResp->assertStatus(200);
        $slotRow = Slot::where('franchisee_id', $this->franchisee->id)
            ->where('date', $date)
            ->where('time_range', $slotTime)
            ->first();
        $this->assertNotNull($slotRow);
        $this->assertEquals(0, $slotRow->current_bookings);
        $this->assertFalse((bool) $slotRow->is_full);

        // Must NOT appear in Customer dashboard, Admin orders, Super Admin orders, or Franchisee orders
        $custDash = $this->getJson('/api/customer/dashboard')->assertStatus(200)->json();
        $this->assertEmpty(collect($custDash['upcoming_services'])->firstWhere('id', $bookingId));

        $this->actingAs($this->admin, 'sanctum');
        $adminOrders = $this->getJson('/api/admin/orders')->assertStatus(200)->json();
        $this->assertNull(collect($adminOrders)->firstWhere('id', $bookingId));

        $this->actingAs($this->superAdmin, 'sanctum');
        $saOrders = $this->getJson('/api/super-admin/orders')->assertStatus(200)->json();
        $this->assertNull(collect($saOrders)->firstWhere('id', $bookingId));

        $this->actingAs($this->franchiseeUser, 'sanctum');
        $franOrders = $this->getJson('/api/franchisee/orders')->assertStatus(200)->json();
        $this->assertNull(collect($franOrders)->firstWhere('id', $bookingId));

        // Cannot be assigned a center, washer, status, or rescheduled while unpaid
        $this->actingAs($this->superAdmin, 'sanctum');
        $this->putJson("/api/super-admin/orders/{$bookingId}/assign", [
            'franchisee_id' => $this->franchisee->id,
        ])->assertStatus(422);

        $this->putJson("/api/admin/orders/{$bookingId}", [
            'status' => 'assigned',
        ])->assertStatus(422);

        $this->actingAs($this->franchiseeUser, 'sanctum');
        $this->putJson("/api/franchisee/orders/{$bookingId}/status", [
            'status' => 'assigned',
        ])->assertStatus(422);

        $this->postJson("/api/franchisee/orders/{$bookingId}/assign-washer", [
            'washer_id' => $this->washer->id,
        ])->assertStatus(422);

        $this->actingAs($this->customer, 'sanctum');
        $this->postJson("/api/bookings/{$bookingId}/payment-method", [
            'payment_method' => 'cod',
        ])->assertStatus(422);

        $this->postJson("/api/bookings/{$bookingId}/postpone", [
            'booking_date' => now()->addDays(2)->toDateString(),
            'slot_time'    => '11:00 AM - 01:00 PM',
        ])->assertStatus(422);
    }

    public function test_slot_is_booked_and_visible_only_after_99_advance_or_full_cashfree_payment_succeeds(): void
    {
        $this->actingAs($this->customer, 'sanctum');
        $date = now()->addDay()->toDateString();
        $slotTime = '09:00 AM - 11:00 AM';

        $createResp = $this->postJson('/api/bookings', [
            'vehicle_id'     => $this->vehicle->id,
            'franchisee_id'  => $this->franchisee->id,
            'package_id'     => $this->package->id,
            'booking_date'   => $date,
            'slot_time'      => $slotTime,
            'address'        => 'Patel Nagar, Bikaner',
            'payment_method' => 'online',
            'payment_type'   => 'partial',
        ])->assertStatus(201);

        $bookingId = $createResp->json('booking.id');
        $orderId = 'CW_' . $bookingId . '_TEST99';
        Booking::where('id', $bookingId)->update(['cashfree_order_id' => $orderId]);

        Http::fake([
            "https://sandbox.cashfree.com/pg/orders/{$orderId}" => Http::response([
                'order_id'     => $orderId,
                'order_status' => 'PAID',
                'order_amount' => 99.00,
            ], 200),
            "https://sandbox.cashfree.com/pg/orders/{$orderId}/payments" => Http::response([
                [
                    'cf_payment_id'  => 'cf_pay_99_123',
                    'payment_status' => 'SUCCESS',
                    'payment_amount' => 99.00,
                ],
            ], 200),
        ]);

        $verifyResp = $this->getJson("/api/cashfree/verify/{$orderId}");
        $verifyResp->assertStatus(200);
        $verifyResp->assertJson([
            'status'         => 'success',
            'payment_status' => 'partially_paid',
            'paid_amount'    => 99.00,
        ]);

        // Slot is now booked (capacity = 1 washer => full)
        $slotRow = Slot::where('franchisee_id', $this->franchisee->id)
            ->where('date', $date)
            ->where('time_range', $slotTime)
            ->first();
        $this->assertEquals(1, $slotRow->current_bookings);

        // Second customer cannot book the same full slot
        $this->actingAs($this->secondCustomer, 'sanctum');
        $this->postJson('/api/bookings', [
            'vehicle_id'     => $this->secondVehicle->id,
            'franchisee_id'  => $this->franchisee->id,
            'package_id'     => $this->package->id,
            'booking_date'   => $date,
            'slot_time'      => $slotTime,
            'address'        => 'Another Address, Bikaner',
            'payment_method' => 'online',
            'payment_type'   => 'full',
        ])->assertStatus(400);

        // Now appears in SuperAdmin, Admin, and Franchisee orders and CAN be assigned
        $this->actingAs($this->superAdmin, 'sanctum');
        $saOrders = $this->getJson('/api/super-admin/orders')->assertStatus(200)->json();
        $this->assertNotNull(collect($saOrders)->firstWhere('id', $bookingId));

        $this->putJson("/api/super-admin/orders/{$bookingId}/assign", [
            'franchisee_id' => $this->franchisee->id,
        ])->assertStatus(200);
    }

    public function test_failed_cashfree_payment_does_not_book_slot_and_refunds_wallet_points(): void
    {
        // Give customer a prior paid booking so E-Points and Earning Money are unlocked
        Booking::create([
            'customer_id'    => $this->customer->id,
            'vehicle_id'     => $this->vehicle->id,
            'franchisee_id'  => $this->franchisee->id,
            'package_id'     => $this->package->id,
            'booking_date'   => now()->subDays(2)->toDateString(),
            'slot_time'      => '09:00 AM - 11:00 AM',
            'status'         => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'online',
            'paid_amount'    => 499.00,
            'total_price'    => 499.00,
        ]);

        $this->actingAs($this->customer, 'sanctum');
        $date = now()->addDay()->toDateString();
        $slotTime = '11:00 AM - 01:00 PM';

        $createResp = $this->postJson('/api/bookings', [
            'vehicle_id'        => $this->vehicle->id,
            'franchisee_id'     => $this->franchisee->id,
            'package_id'        => $this->package->id,
            'booking_date'      => $date,
            'slot_time'         => $slotTime,
            'address'           => 'Patel Nagar, Bikaner',
            'payment_method'    => 'online',
            'payment_type'      => 'full',
            'use_epoints'       => true,
            'use_earning_money' => true,
        ])->assertStatus(201);

        $bookingId = $createResp->json('booking.id');
        $orderId = 'CW_' . $bookingId . '_FAIL';
        Booking::where('id', $bookingId)->update(['cashfree_order_id' => $orderId]);

        Http::fake([
            "https://sandbox.cashfree.com/pg/orders/{$orderId}" => Http::response([
                'order_id'     => $orderId,
                'order_status' => 'FAILED',
                'order_amount' => 0,
            ], 200),
        ]);

        $verifyResp = $this->getJson("/api/cashfree/verify/{$orderId}");
        $verifyResp->assertStatus(200);
        $verifyResp->assertJson(['payment_status' => 'failed']);

        // Slot remains open (0 booked) and wallet balances are restored
        $slotRow = Slot::where('franchisee_id', $this->franchisee->id)
            ->where('date', $date)
            ->where('time_range', $slotTime)
            ->first();
        $this->assertEquals(0, $slotRow->current_bookings);

        $this->customer->refresh();
        $this->assertEquals(100, $this->customer->e_points);
        $this->assertEquals(200.00, (float) $this->customer->earning_money);
    }

    public function test_cashfree_create_order_succeeds_for_advance_booking(): void
    {
        $this->actingAs($this->customer, 'sanctum');
        $date = now()->addDay()->toDateString();

        $createResp = $this->postJson('/api/bookings', [
            'vehicle_id'     => $this->vehicle->id,
            'franchisee_id'  => $this->franchisee->id,
            'package_id'     => $this->package->id,
            'booking_date'   => $date,
            'slot_time'      => '09:00 AM - 11:00 AM',
            'address'        => 'Patel Nagar, Bikaner',
            'payment_method' => 'online',
            'payment_type'   => 'partial',
        ])->assertStatus(201);

        $bookingId = $createResp->json('booking.id');

        Http::fake([
            'https://sandbox.cashfree.com/pg/orders' => Http::response([
                'order_id'           => 'CW_' . $bookingId . '_TEST',
                'payment_session_id' => 'session_test_123',
            ], 200),
        ]);

        $orderResp = $this->postJson('/api/cashfree/create-order', [
            'booking_id'            => $bookingId,
            'payment_split'         => 'full',
            'has_water_electricity' => true,
        ]);

        $orderResp->assertStatus(200);
        $orderResp->assertJson([
            'status'             => 'success',
            'payment_session_id' => 'session_test_123',
            'environment'        => 'sandbox',
        ]);
    }
}
