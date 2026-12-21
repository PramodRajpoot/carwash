<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Franchisee;
use App\Models\Booking;
use App\Models\Subscription;
use App\Models\WalletTransaction;
use App\Models\PlatformSetting;
use App\Models\ServiceCategory;
use App\Models\ServiceType;
use App\Models\ServicePackage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SuperAdminController extends Controller
{
    // ─── Dashboard ───────────────────────────────────────────────

    public function dashboard()
    {
        $now = now();
        $thirtyDaysAgo = now()->subDays(30);
        
        $credits = WalletTransaction::where('type', 'credit')->where('status', 'confirmed')->sum('amount');
        $debits = WalletTransaction::where('type', 'debit')->where('status', 'confirmed')->sum('amount');
        $total_wallet_balance = $credits - $debits;

        // Daily Revenue (last 30 days)
        $dailyRevenue = Booking::where('status', 'completed')
            ->where('booking_date', '>=', $thirtyDaysAgo->toDateString())
            ->groupBy('booking_date')
            ->orderBy('booking_date')
            ->selectRaw('DATE(booking_date) as date, sum(total_price) as revenue')
            ->get();

        // Monthly Revenue (current year)
        $monthlyRevenue = Booking::where('status', 'completed')
            ->whereYear('booking_date', $now->year)
            ->groupByRaw('MONTH(booking_date)')
            ->orderByRaw('MONTH(booking_date)')
            ->selectRaw('MONTH(booking_date) as month, sum(total_price) as revenue')
            ->get();

        // Booking Analytics (Status Count)
        $bookingAnalytics = Booking::confirmedOrder()
            ->groupBy('status')
            ->selectRaw('status, count(*) as count')
            ->get();

        // Services & City wise Revenue
        $serviceRevenue = Booking::where('bookings.status', 'completed')
            ->join('service_packages', 'bookings.package_id', '=', 'service_packages.id')
            ->groupBy('service_packages.name')
            ->selectRaw('service_packages.name as service_name, sum(bookings.total_price) as revenue')
            ->get();

        $cityRevenue = Booking::where('bookings.status', 'completed')
            ->join('franchisees', 'bookings.franchisee_id', '=', 'franchisees.id')
            ->groupBy('franchisees.city')
            ->selectRaw('franchisees.city as city, sum(bookings.total_price) as revenue')
            ->get();

        // Franchise wise Revenue
        $franchiseRevenue = Booking::where('bookings.status', 'completed')
            ->join('franchisees', 'bookings.franchisee_id', '=', 'franchisees.id')
            ->groupBy('franchisees.center_name')
            ->selectRaw('franchisees.center_name as center, sum(bookings.total_price) as revenue')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        // Partner Growth (new franchisees per month current year)
        $partnerGrowth = User::where('role', 'franchisee')
            ->whereYear('created_at', $now->year)
            ->groupByRaw('MONTH(created_at)')
            ->orderByRaw('MONTH(created_at)')
            ->selectRaw('MONTH(created_at) as month, count(*) as count')
            ->get();

        return response()->json([
            // Cards
            'gross_revenue' => Booking::where('status', 'completed')->sum('total_price'),
            'total_bookings' => Booking::confirmedOrder()->count(),
            'pending_bookings' => Booking::confirmedOrder()->where('status', 'pending')->count(),
            'completed_bookings' => Booking::confirmedOrder()->where('status', 'completed')->count(),
            'cancelled_bookings' => Booking::confirmedOrder()->where('status', 'cancelled')->count(),
            'total_subscriptions' => Subscription::count(),
            'active_cities' => Franchisee::whereHas('user', function($q) { $q->where('status', 'active'); })->distinct('city')->count('city'),
            'inactive_cities' => Franchisee::whereHas('user', function($q) { $q->where('status', '!=', 'active'); })->distinct('city')->count('city'),
            'total_franchise' => User::where('role', 'franchisee')->count(),
            'total_wallet_balance' => $total_wallet_balance,
            'total_referrals' => User::whereNotNull('referred_by')->count(),
            'active_franchise_partners' => User::where('role', 'franchisee')->where('status', 'active')->count(),
            'inactive_franchise_partners' => User::where('role', 'franchisee')->where('status', '!=', 'active')->count(),
            
            // Analytics
            'daily_revenue' => $dailyRevenue,
            'monthly_revenue' => $monthlyRevenue,
            'booking_analytics' => $bookingAnalytics,
            'service_revenue' => $serviceRevenue,
            'city_revenue' => $cityRevenue,
            'franchise_revenue' => $franchiseRevenue,
            'partner_growth' => $partnerGrowth,
        ]);
    }

    // ─── Admin Management ────────────────────────────────────────

    public function getAdmins()
    {
        $admins = User::whereIn('role', ['admin', 'super_admin'])
            ->orderBy('created_at', 'desc')
            ->get(['id', 'name', 'email', 'phone', 'role', 'status', 'created_at']);

        return response()->json($admins);
    }

    public function createAdmin(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|unique:users',
            'phone'    => 'nullable|string|max:20',
            'password' => 'required|string|min:6',
            'role'     => 'required|in:admin,super_admin',
        ]);

        $referralCode = strtoupper(Str::random(8));
        while (User::where('referral_code', $referralCode)->exists()) {
            $referralCode = strtoupper(Str::random(8));
        }

        $admin = User::create([
            'name'          => $request->name,
            'email'         => $request->email,
            'phone'         => $request->phone,
            'password'      => Hash::make($request->password),
            'role'          => $request->role,
            'referral_code' => $referralCode,
            'status'        => 'active',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Admin created successfully.',
            'admin'   => $admin,
        ], 201);
    }

    public function updateAdmin(Request $request, $id)
    {
        $admin = User::whereIn('role', ['admin', 'super_admin'])->findOrFail($id);

        $request->validate([
            'name'   => 'nullable|string|max:255',
            'email'  => 'nullable|string|email|unique:users,email,' . $admin->id,
            'phone'  => 'nullable|string|max:20',
            'role'   => 'nullable|in:admin,super_admin',
            'status' => 'nullable|in:active,suspended',
        ]);

        $admin->update(array_filter($request->only('name', 'email', 'phone', 'role', 'status')));

        return response()->json([
            'status'  => 'success',
            'message' => 'Admin updated.',
            'admin'   => $admin->fresh(),
        ]);
    }

    public function deleteAdmin($id)
    {
        $admin = User::whereIn('role', ['admin', 'super_admin'])->findOrFail($id);

        if ($admin->role === 'super_admin') {
            return response()->json(['status' => 'error', 'message' => 'Cannot delete Super Admin.'], 400);
        }

        $admin->delete();
        return response()->json(['status' => 'success', 'message' => 'Admin deleted.']);
    }

    // ─── Platform Settings ───────────────────────────────────────

    public function getSettings()
    {
        $defaults = [
            ['key' => 'epoints_per_referral',    'value' => '10',    'group' => 'referral', 'label' => 'E-Points per Referral'],
            ['key' => 'min_wallet_redemption',   'value' => '1000',  'group' => 'wallet',   'label' => 'Minimum E-Points to Redeem'],
            ['key' => 'default_royalty_percent', 'value' => '100',   'group' => 'royalty',  'label' => 'Default Royalty Amount (₹)'],
            ['key' => 'referral_discount_pct',   'value' => '10',    'group' => 'referral', 'label' => 'First Booking Discount for Referred Customer (%)'],
            ['key' => 'sms_notifications',       'value' => 'false', 'group' => 'notifications', 'label' => 'Enable SMS Notifications'],
            ['key' => 'email_notifications',     'value' => 'true',  'group' => 'notifications', 'label' => 'Enable Email Notifications'],
            ['key' => 'push_notifications',      'value' => 'false', 'group' => 'notifications', 'label' => 'Enable Push Notifications'],
            ['key' => 'platform_name',           'value' => 'Cleanatdoorstep', 'group' => 'general', 'label' => 'Platform Name'],
        ];

        foreach ($defaults as $d) {
            $setting = PlatformSetting::firstOrNew(['key' => $d['key']]);
            $setting->group = $d['group'];
            $setting->label = $d['label'];
            if (!$setting->exists) {
                $setting->value = $d['value'];
            }
            $setting->save();
        }

        $settings = PlatformSetting::orderBy('group')->get();
        return response()->json($settings);
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'settings'          => 'required|array',
            'settings.*.key'   => 'required|string',
            'settings.*.value' => 'required',
        ]);

        foreach ($request->settings as $setting) {
            PlatformSetting::set($setting['key'], $setting['value']);
        }

        return response()->json(['status' => 'success', 'message' => 'Settings updated.']);
    }

    // ─── Full Database Access ────────────────────────────────────

    public function getAllUsers()
    {
        return response()->json(User::with(['franchisee', 'vehicles'])->orderBy('created_at', 'desc')->get());
    }

    public function getAllOrders()
    {
        return response()->json(Booking::confirmedOrder()
            ->with(['customer:id,name,phone,email,address', 'vehicle', 'franchisee', 'package', 'washer.user'])
            ->orderByRaw("CASE WHEN status IN ('pending', 'assigned', 'ongoing', 'postponed') AND booking_date >= CURDATE() THEN 0 ELSE 1 END ASC")
            ->orderByRaw("CASE WHEN status IN ('pending', 'assigned', 'ongoing', 'postponed') AND booking_date >= CURDATE() THEN booking_date END ASC")
            ->orderByRaw("CASE WHEN status IN ('pending', 'assigned', 'ongoing', 'postponed') AND booking_date >= CURDATE() THEN STR_TO_DATE(TRIM(SUBSTRING_INDEX(slot_time, '-', 1)), '%h:%i %p') END ASC")
            ->orderBy('booking_date', 'desc')
            ->orderByRaw("STR_TO_DATE(TRIM(SUBSTRING_INDEX(slot_time, '-', 1)), '%h:%i %p') DESC")
            ->orderBy('id', 'desc')
            ->get());
    }

    public function getAllWalletTransactions()
    {
        return response()->json(
            WalletTransaction::with('user:id,name,email')
                ->orderBy('created_at', 'desc')
                ->paginate(50)
        );
    }

    public function createOrder(Request $request)
    {
        $request->validate([
            'customer_id'   => 'required|exists:users,id',
            'vehicle_id'    => 'required|exists:vehicles,id',
            'package_id'    => 'nullable|exists:service_packages,id',
            'franchisee_id' => 'nullable|exists:franchisees,id',
            'booking_date'  => 'required|date|after_or_equal:today',
            'slot_time'     => 'required|string',
            'address'       => 'nullable|string|max:1000',
            'total_price'   => 'required|numeric|min:0',
            'gst_amount'    => 'nullable|numeric|min:0',
            'payment_status'=> 'required|in:unpaid,paid,partially_paid',
        ]);

        $gstAmount = $request->filled('gst_amount')
            ? (float)$request->gst_amount
            : round((float)$request->total_price * 0.18 / 1.18, 2);

        $customer = User::find($request->customer_id);
        $bookingAddress = $request->filled('address')
            ? trim($request->input('address'))
            : ($customer ? $customer->address : null);

        $paidAmount = $request->payment_status === 'paid'
            ? (float) $request->total_price
            : (float) $request->input('paid_amount', 0);

        $booking = Booking::create([
            'customer_id'    => $request->customer_id,
            'vehicle_id'     => $request->vehicle_id,
            'package_id'     => $request->package_id,
            'franchisee_id'  => $request->franchisee_id,
            'booking_date'   => $request->booking_date,
            'slot_time'      => $request->slot_time,
            'address'        => $bookingAddress,
            'total_price'    => $request->total_price,
            'gst_amount'     => $gstAmount,
            'payment_status' => $request->payment_status,
            'payment_type'   => $request->payment_status === 'partially_paid' ? 'partial' : 'full',
            'advance_amount' => $request->payment_status === 'partially_paid' ? $paidAmount : (float) $request->total_price,
            'paid_amount'    => $paidAmount,
            'status'         => $request->franchisee_id ? 'assigned' : 'pending',
            'payment_method' => 'manual',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Booking created successfully.',
            'booking' => $booking->load(['customer', 'vehicle', 'franchisee', 'package'])
        ], 201);
    }

    public function assignOrder(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);

        if ($booking->status === 'completed' || $booking->status === 'cancelled') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Completed or cancelled bookings cannot be edited.',
            ], 422);
        }

        if ($booking->payment_method !== 'manual' && !$booking->isSlotBooked()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot assign center to an unpaid booking. At least ₹99 advance or full payment is required.',
            ], 422);
        }

        $request->validate(['franchisee_id' => 'required|exists:franchisees,id']);

        $oldFranchiseeId = $booking->franchisee_id;

        $booking->update([
            'franchisee_id' => $request->franchisee_id,
            'status' => 'assigned'
        ]);

        \App\Http\Controllers\BookingController::syncSlotBookings($oldFranchiseeId, $booking->booking_date, $booking->slot_time);
        \App\Http\Controllers\BookingController::syncSlotBookings($booking->franchisee_id, $booking->booking_date, $booking->slot_time);

        return response()->json(['status' => 'success', 'message' => 'Booking assigned successfully.', 'booking' => $booking]);
    }

    public function rescheduleOrder(Request $request, $id)
    {
        $booking = Booking::with('package')->findOrFail($id);

        if ($booking->status === 'completed' || $booking->status === 'cancelled') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Completed or cancelled wash bookings cannot be edited or rescheduled.',
            ], 422);
        }

        if ($booking->payment_method !== 'manual' && !$booking->isSlotBooked()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot reschedule an unpaid booking. At least ₹99 advance or full payment is required.',
            ], 422);
        }

        $request->validate([
            'booking_date' => 'required|date|after_or_equal:today',
            'slot_time'    => 'required|string'
        ]);

        $oldDate = $booking->booking_date;
        $oldSlotTime = $booking->slot_time;

        $booking->update([
            'booking_date' => $request->booking_date,
            'slot_time'    => $request->slot_time,
            'status'       => $booking->status === 'pending' ? 'pending' : 'postponed'
        ]);

        \App\Http\Controllers\BookingController::syncSlotBookings($booking->franchisee_id, $oldDate, $oldSlotTime);
        \App\Http\Controllers\BookingController::syncSlotBookings($booking->franchisee_id, $booking->booking_date, $booking->slot_time);

        return response()->json(['status' => 'success', 'message' => 'Booking rescheduled successfully.', 'booking' => $booking]);
    }

    public function changePlan(Request $request, $id)
    {
        $booking = Booking::with('package')->findOrFail($id);

        if ($booking->status === 'completed' || $booking->status === 'cancelled') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Completed or cancelled bookings cannot be edited.',
            ], 422);
        }

        if ($booking->payment_method !== 'manual' && !$booking->isSlotBooked()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot modify an unpaid booking. At least ₹99 advance or full payment is required.',
            ], 422);
        }

        $request->validate([
            'package_id'      => 'required|exists:service_packages,id',
            'total_price'     => 'required|numeric|min:0',
            'gst_amount'      => 'nullable|numeric|min:0',
            'addon_services'  => 'nullable|array',
            'addon_services.*.name'  => 'required_with:addon_services|string',
            'addon_services.*.price' => 'required_with:addon_services|numeric|min:0',
            'addon_price'     => 'nullable|numeric|min:0',
        ]);

        $totalPrice = (float) round($request->total_price);
        $gstAmount = $request->filled('gst_amount')
            ? (float) round($request->gst_amount)
            : (float) round($totalPrice * 0.18 / 1.18);

        $updateData = [
            'package_id'  => $request->package_id,
            'total_price' => $totalPrice,
            'gst_amount'  => $gstAmount,
        ];

        if ($request->has('addon_services')) {
            $updateData['addon_services'] = $request->addon_services;
            $updateData['addon_price'] = $request->addon_price ?? 0;
        }

        $booking->update($updateData);

        return response()->json(['status' => 'success', 'message' => 'Plan updated successfully.', 'booking' => $booking->load('package')]);
    }

    public function cancelOrder(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);

        if ($booking->status === 'completed' || $booking->status === 'cancelled') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Booking cannot be cancelled in its current state.',
            ], 422);
        }

        $booking->update(['status' => 'cancelled']);

        // Refund points if epoints_used > 0
        if ($booking->epoints_used > 0) {
            $customer = $booking->customer;
            if ($customer) {
                $customer->increment('e_points', $booking->epoints_used);
                \App\Models\WalletTransaction::create([
                    'user_id'     => $customer->id,
                    'type'        => 'credit',
                    'amount'      => $booking->epoints_used,
                    'source'      => 'booking_refund',
                    'status'      => 'confirmed',
                    'description' => "Refunded {$booking->epoints_used} E-Points for cancelled booking #{$booking->id}",
                ]);
            }
        }

        // Refund earning money if earning_money_used > 0
        if ($booking->earning_money_used > 0) {
            $customer = $booking->customer;
            if ($customer) {
                $customer->increment('earning_money', $booking->earning_money_used);
                \App\Models\WalletTransaction::create([
                    'user_id'     => $customer->id,
                    'type'        => 'credit',
                    'amount'      => $booking->earning_money_used,
                    'source'      => 'booking_earning_refund',
                    'status'      => 'confirmed',
                    'description' => "Refunded ₹{$booking->earning_money_used} Earning Money for cancelled booking #{$booking->id}",
                ]);
            }
        }

        // Synchronize slot count: only bookings with full payment or at least ₹99 occupy slots
        \App\Http\Controllers\BookingController::syncSlotBookings(
            $booking->franchisee_id,
            $booking->booking_date,
            $booking->slot_time
        );

        return response()->json(['status' => 'success', 'message' => 'Booking cancelled successfully.', 'booking' => $booking]);
    }

    public function refundOrder(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);
        if ($booking->status !== 'cancelled') {
            return response()->json(['status' => 'error', 'message' => 'Only cancelled bookings can be refunded.'], 400);
        }
        $booking->update(['payment_status' => 'refunded']);
        return response()->json(['status' => 'success', 'message' => 'Booking refunded successfully.', 'booking' => $booking]);
    }

    public function downloadInvoice($id)
    {
        $booking = Booking::with(['customer', 'vehicle', 'franchisee', 'package'])->findOrFail($id);
        return view('invoice.booking', compact('booking'));
    }

    // ─── Categories Management ──────────────────────────────────────────

    public function getCategories()
    {
        return response()->json(ServiceCategory::all());
    }

    public function createCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive'
        ]);

        $category = ServiceCategory::create($request->all());
        return response()->json(['status' => 'success', 'message' => 'Category created successfully.', 'category' => $category]);
    }

    public function updateCategory(Request $request, $id)
    {
        $category = ServiceCategory::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive'
        ]);

        $category->update($request->all());
        return response()->json(['status' => 'success', 'message' => 'Category updated successfully.', 'category' => $category]);
    }

    public function deleteCategory($id)
    {
        $category = ServiceCategory::findOrFail($id);
        $category->delete();
        return response()->json(['status' => 'success', 'message' => 'Category deleted successfully.']);
    }

    // ─── Service Types Management ────────────────────────────────────────

    public function getServiceTypes()
    {
        return response()->json(ServiceType::all());
    }

    public function createServiceType(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:100|unique:service_types,code',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive'
        ]);

        $code = $request->filled('code') 
            ? Str::slug($request->code, '_') 
            : Str::slug($request->name, '_');

        if (ServiceType::where('code', $code)->exists()) {
            $code = $code . '_' . time();
        }

        $serviceType = ServiceType::create([
            'name' => $request->name,
            'code' => $code,
            'description' => $request->description,
            'status' => $request->status,
        ]);

        return response()->json(['status' => 'success', 'message' => 'Service type created successfully.', 'service_type' => $serviceType]);
    }

    public function updateServiceType(Request $request, $id)
    {
        $serviceType = ServiceType::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:100|unique:service_types,code,' . $id,
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive'
        ]);

        $oldCode = $serviceType->code;
        $code = $request->filled('code') 
            ? Str::slug($request->code, '_') 
            : $serviceType->code;

        $serviceType->update([
            'name' => $request->name,
            'code' => $code,
            'description' => $request->description,
            'status' => $request->status,
        ]);

        if ($oldCode !== $code) {
            ServicePackage::where('vehicle_type', $oldCode)->update(['vehicle_type' => $code]);
        }

        return response()->json(['status' => 'success', 'message' => 'Service type updated successfully.', 'service_type' => $serviceType]);
    }

    public function deleteServiceType($id)
    {
        $serviceType = ServiceType::findOrFail($id);

        $packagesCount = ServicePackage::where('vehicle_type', $serviceType->code)->count();
        if ($packagesCount > 0) {
            return response()->json([
                'status' => 'error',
                'message' => "Cannot delete this service type because {$packagesCount} package(s) are currently associated with it. Please reassign or delete them first."
            ], 422);
        }

        $serviceType->delete();
        return response()->json(['status' => 'success', 'message' => 'Service type deleted successfully.']);
    }

    // ─── Services Management ────────────────────────────────────────────

    public function getServices(Request $request)
    {
        $query = ServicePackage::with(['category', 'addons'])->orderBy('id', 'desc');
        if ($request->has('is_addon')) {
            $query->where('is_addon', filter_var($request->is_addon, FILTER_VALIDATE_BOOLEAN));
        }
        return response()->json($query->get());
    }

    public function manageServiceAddons(Request $request, $id)
    {
        $service = ServicePackage::findOrFail($id);

        if ($request->filled('new_addon_name')) {
            $request->validate([
                'new_addon_name' => 'required|string|max:255',
                'new_addon_price' => 'required|numeric|min:0',
                'new_addon_description' => 'nullable|string',
            ]);

            $newAddon = ServicePackage::create([
                'name' => $request->new_addon_name,
                'price' => $request->new_addon_price,
                'description' => $request->new_addon_description,
                'vehicle_type' => $service->vehicle_type ?? 'all',
                'category_id' => $service->category_id,
                'is_addon' => true,
                'frequency_days' => 1,
                'max_bookings' => 1,
            ]);

            $service->addons()->attach($newAddon->id);
        }

        if ($request->has('addon_ids')) {
            $request->validate([
                'addon_ids' => 'nullable|array',
                'addon_ids.*' => 'exists:service_packages,id'
            ]);
            $service->addons()->sync($request->addon_ids ?? []);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Add-ons updated successfully.',
            'service' => $service->load(['category', 'addons'])
        ]);
    }

    public function createService(Request $request)
    {
        $isAddon = filter_var($request->input('is_addon', false), FILTER_VALIDATE_BOOLEAN);

        $rules = [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'vehicle_type' => $isAddon ? 'nullable|string|max:100' : 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'frequency_days' => $isAddon ? 'nullable|integer' : 'required|integer|min:1',
            'max_bookings' => $isAddon ? 'nullable|integer' : 'required|integer|min:1',
            'category_id' => 'nullable|exists:service_categories,id',
            'custom_badge' => 'nullable|string|max:255',
            'show_starting_at' => 'nullable',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_addon' => 'nullable',
            'is_subscription' => 'nullable',
        ];

        $request->validate($rules);

        $data = [
            'name'             => $request->input('name'),
            'description'      => $request->input('description'),
            'vehicle_type'     => $request->input('vehicle_type', $isAddon ? 'all' : 'all'),
            'price'            => $request->input('price'),
            'frequency_days'   => $request->input('frequency_days', $isAddon ? 1 : 30),
            'max_bookings'     => $request->input('max_bookings', 1),
            'category_id'      => $request->input('category_id'),
            'custom_badge'     => $request->input('custom_badge'),
            'show_starting_at' => !$isAddon && filter_var($request->input('show_starting_at', false), FILTER_VALIDATE_BOOLEAN),
            'is_addon'         => $isAddon,
        ];

        if ($request->has('is_subscription')) {
            $data['is_subscription'] = filter_var($request->input('is_subscription'), FILTER_VALIDATE_BOOLEAN);
        }

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('services', 'public');
            $data['image_path'] = $path;
        }

        $service = ServicePackage::create($data);
        return response()->json(['status' => 'success', 'message' => 'Service created successfully.', 'service' => $service->load('category')]);
    }

    public function updateService(Request $request, $id)
    {
        $service = ServicePackage::findOrFail($id);
        $isAddon = $request->has('is_addon') 
            ? filter_var($request->input('is_addon'), FILTER_VALIDATE_BOOLEAN) 
            : $service->is_addon;

        $rules = [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'vehicle_type' => $isAddon ? 'nullable|string|max:100' : 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'frequency_days' => $isAddon ? 'nullable|integer' : 'required|integer|min:1',
            'max_bookings' => $isAddon ? 'nullable|integer' : 'required|integer|min:1',
            'category_id' => 'nullable|exists:service_categories,id',
            'custom_badge' => 'nullable|string|max:255',
            'show_starting_at' => 'nullable',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_addon' => 'nullable',
            'is_subscription' => 'nullable',
        ];

        $request->validate($rules);

        $data = [
            'name'           => $request->input('name'),
            'description'    => $request->input('description'),
            'vehicle_type'   => $request->input('vehicle_type'),
            'price'          => $request->input('price'),
            'frequency_days' => $request->input('frequency_days', $isAddon ? 1 : $service->frequency_days),
            'max_bookings'   => $request->input('max_bookings', $isAddon ? 1 : $service->max_bookings),
            'category_id'    => $request->input('category_id'),
            'custom_badge'   => $request->input('custom_badge'),
        ];

        if ($request->has('is_addon')) {
            $data['is_addon'] = $isAddon;
        }

        if ($isAddon) {
            $data['show_starting_at'] = false;
        } elseif ($request->has('show_starting_at')) {
            $data['show_starting_at'] = filter_var($request->input('show_starting_at'), FILTER_VALIDATE_BOOLEAN);
        }

        if ($request->has('is_subscription')) {
            $data['is_subscription'] = filter_var($request->input('is_subscription'), FILTER_VALIDATE_BOOLEAN);
        }

        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($service->image_path) {
                Storage::disk('public')->delete($service->image_path);
            }
            $path = $request->file('image')->store('services', 'public');
            $data['image_path'] = $path;
        }

        $service->update($data);
        return response()->json(['status' => 'success', 'message' => 'Service updated successfully.', 'service' => $service->load('category')]);
    }

    public function toggleStartingAt(Request $request, $id)
    {
        $service = ServicePackage::findOrFail($id);

        if ($service->is_addon) {
            return response()->json([
                'status' => 'error',
                'message' => 'STARTING AT badge is not applicable to add-on services.',
            ], 422);
        }

        $nextValue = $request->has('show_starting_at')
            ? filter_var($request->input('show_starting_at'), FILTER_VALIDATE_BOOLEAN)
            : !$service->show_starting_at;

        $service->update(['show_starting_at' => $nextValue]);

        return response()->json([
            'status' => 'success',
            'message' => $nextValue ? 'STARTING AT text enabled.' : 'STARTING AT text hidden.',
            'service' => $service->load(['category', 'addons']),
        ]);
    }

    public function deleteService($id)
    {
        $service = ServicePackage::findOrFail($id);
        if ($service->image_path) {
            Storage::disk('public')->delete($service->image_path);
        }
        $service->delete();
        return response()->json(['status' => 'success', 'message' => 'Service deleted successfully.']);
    }

    // ── Customer Management ──────────────────────────────────────────────────

    public function getCustomers(Request $request)
    {
        $query = User::where('role', 'customer')
            ->withCount(['bookings', 'supportTickets']);

        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->has('status') && !empty($request->status)) {
            if ($request->status === 'blocked' || $request->status === 'suspended') {
                $query->whereIn('status', ['blocked', 'suspended']);
            } else {
                $query->where('status', $request->status);
            }
        }

        $perPage = $request->input('per_page', 10);
        $customers = $query->orderBy('created_at', 'desc')->paginate($perPage);
            
        return response()->json($customers);
    }

    public function getCustomerDetails($id)
    {
        $customer = User::where('role', 'customer')
            ->with([
                'vehicles',
                'bookings' => function($q) { $q->orderBy('booking_date', 'desc')->orderBy('id', 'desc'); },
                'bookings.package',
                'bookings.vehicle',
                'bookings.washer.user',
                'subscriptions' => function($q) { $q->orderBy('created_at', 'desc'); },
                'subscriptions.package',
                'walletTransactions' => function($q) { $q->orderBy('created_at', 'desc'); },
                'supportTickets' => function($q) { $q->orderBy('created_at', 'desc'); },
                'referrals',
                'referrer',
                'bankDetail',
                'withdrawalRequests' => function($q) { $q->orderBy('created_at', 'desc'); }
            ])
            ->findOrFail($id);
            
        return response()->json($customer);
    }

    public function toggleCustomerStatus($id)
    {
        $customer = User::where('role', 'customer')->findOrFail($id);
        $isCurrentlyBlocked = in_array($customer->status, ['blocked', 'suspended']);
        $newStatus = $isCurrentlyBlocked ? 'active' : 'suspended';
        $customer->status = $newStatus;
        $customer->save();

        if ($newStatus === 'suspended') {
            $customer->tokens()->delete();
        }
        
        return response()->json([
            'status' => 'success',
            'message' => 'Customer has been ' . ($newStatus === 'suspended' ? 'blocked and suspended' : 'activated') . ' successfully.',
            'customer_status' => $customer->status
        ]);
    }
}
