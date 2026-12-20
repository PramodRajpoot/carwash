<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Franchisee;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminReportsPaymentModeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_reports_splits_and_filters_online_and_offline_received_amounts(): void
    {
        $suffix = uniqid();
        $date = '2026-12-15';

        $admin = User::create([
            'name'     => 'Super Admin ' . $suffix,
            'email'    => 'sa-rep-' . $suffix . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'super_admin',
            'status'   => 'active',
        ]);

        $owner = User::create([
            'name'     => 'Owner ' . $suffix,
            'email'    => 'owner-rep-' . $suffix . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'franchisee',
            'status'   => 'active',
        ]);

        $franchisee = Franchisee::create([
            'user_id'            => $owner->id,
            'center_name'        => 'Report Center ' . $suffix,
            'address'            => 'MG Road',
            'city'               => 'Pune',
            'royalty_percentage' => 50,
            'status'             => 'active',
        ]);

        $customer = User::create([
            'name'     => 'Cust ' . $suffix,
            'email'    => 'cust-rep-' . $suffix . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'customer',
            'status'   => 'active',
        ]);

        $vehicle = Vehicle::create([
            'customer_id'  => $customer->id,
            'vehicle_type' => 'sedan',
            'make_model'   => 'City',
            'plate_number' => 'MH12AB1234',
        ]);

        // 1. Full online payment: ₹500 online
        Booking::create([
            'customer_id'    => $customer->id,
            'vehicle_id'     => $vehicle->id,
            'franchisee_id'  => $franchisee->id,
            'booking_date'   => $date,
            'slot_time'      => '09:00 AM - 11:00 AM',
            'status'         => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'online',
            'payment_type'   => 'full',
            'total_price'    => 500,
            'paid_amount'    => 500,
        ]);

        // 2. Partial online ₹99 + remaining COD ₹401 collected offline: total ₹500
        Booking::create([
            'customer_id'         => $customer->id,
            'vehicle_id'          => $vehicle->id,
            'franchisee_id'       => $franchisee->id,
            'booking_date'        => $date,
            'slot_time'           => '11:00 AM - 01:00 PM',
            'status'              => 'completed',
            'payment_status'      => 'paid',
            'payment_method'      => 'cod',
            'payment_type'        => 'partial',
            'advance_amount'      => 99,
            'cashfree_payment_id' => 'cf_' . $suffix,
            'total_price'         => 500,
            'paid_amount'         => 500,
        ]);

        // 3. Full manual/offline payment: ₹300 offline
        Booking::create([
            'customer_id'    => $customer->id,
            'vehicle_id'     => $vehicle->id,
            'franchisee_id'  => $franchisee->id,
            'booking_date'   => $date,
            'slot_time'      => '01:00 PM - 03:00 PM',
            'status'         => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'manual',
            'payment_type'   => 'full',
            'total_price'    => 300,
            'paid_amount'    => 300,
        ]);

        $this->actingAs($admin, 'sanctum');

        // All payments
        $allRes = $this->getJson("/api/admin/reports?franchisee_id={$franchisee->id}&start_date={$date}&end_date={$date}");
        $allRes->assertOk()
            ->assertJsonPath('total_revenue', 1300)
            ->assertJsonPath('online_received', 599)
            ->assertJsonPath('offline_received', 701)
            ->assertJsonPath('total_bookings', 3);

        // Filter: Online Received only (Booking 1: 500 + Booking 2 advance: 99 = 599)
        $onlineRes = $this->getJson("/api/admin/reports?franchisee_id={$franchisee->id}&start_date={$date}&end_date={$date}&payment_mode=online");
        $onlineRes->assertOk()
            ->assertJsonPath('total_revenue', 599)
            ->assertJsonPath('online_received', 599)
            ->assertJsonPath('offline_received', 0)
            ->assertJsonPath('total_bookings', 2);

        // Filter: Offline Received only (Booking 2 rest: 401 + Booking 3: 300 = 701)
        $offlineRes = $this->getJson("/api/admin/reports?franchisee_id={$franchisee->id}&start_date={$date}&end_date={$date}&payment_mode=offline");
        $offlineRes->assertOk()
            ->assertJsonPath('total_revenue', 701)
            ->assertJsonPath('online_received', 0)
            ->assertJsonPath('offline_received', 701)
            ->assertJsonPath('total_bookings', 2);
    }
}

