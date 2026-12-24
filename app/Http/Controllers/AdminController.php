<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Booking;
use App\Models\Franchisee;
use App\Models\Slot;
use App\Models\Coupon;
use App\Models\ServicePackage;
use App\Models\SupportTicket;
use App\Models\RoyaltyPayment;
use App\Models\Washer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;

class AdminController extends Controller
{
    // ─── Dashboard ───────────────────────────────────────────────

    public function dashboard(Request $request)
    {
        $totalUsers       = User::count();
        $activeCustomers  = User::where('role', 'customer')->where('status', 'active')->count();
        $totalFranchisees = Franchisee::count();
        $activeFranchisees   = Franchisee::where('status', 'active')->count();
        $inactiveFranchisees = Franchisee::where('status', '!=', 'active')->count();

        $upcomingOrders = Booking::confirmedOrder()->whereIn('status', ['pending', 'assigned', 'ongoing'])->count();
        $totalIncome    = Booking::where('status', 'completed')->sum('total_price');

        $stats = Booking::confirmedOrder()
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get();

        $monthlyIncome = Booking::where('status', 'completed')
            ->select(DB::raw('sum(total_price) as sum'), DB::raw("DATE_FORMAT(booking_date, '%Y-%m') as month"))
            ->groupBy('month')
            ->orderBy('month', 'asc')
            ->get();

        $totalReferrals = User::whereNotNull('referred_by')->count();

        return response()->json([
            'total_users'          => $totalUsers,
            'active_customers'     => $activeCustomers,
            'total_franchisees'    => $totalFranchisees,
            'active_franchisees'   => $activeFranchisees,
            'inactive_franchisees' => $inactiveFranchisees,
            'upcoming_orders'      => $upcomingOrders,
            'total_income'         => $totalIncome,
            'order_stats'          => $stats,
            'monthly_income'       => $monthlyIncome,
            'total_referrals'      => $totalReferrals,
        ]);
    }

    // ─── Users ───────────────────────────────────────────────────

    public function getUsers(Request $request)
    {
        $users = User::with(['franchisee', 'assignedFranchisee', 'washer.franchisee'])->orderBy('created_at', 'desc')->get();
        return response()->json($users);
    }

    public function createUser(Request $request)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized. Only Super Admin can create users.',
            ], 403);
        }

        $request->validate([
            'name'                   => 'required|string|max:255',
            'email'                  => 'required|string|email|max:255|unique:users',
            'phone'                  => 'required_if:role,outlet_manager|nullable|string|max:20',
            'alternate_phone'        => 'nullable|string|max:20',
            'password'               => 'required|string|min:6',
            'role'                   => 'required|string|in:super_admin,admin,franchisee,washer,outlet_manager,customer',
            'status'                 => 'required_unless:role,outlet_manager|nullable|string|in:active,inactive,suspended',
            'royalty_percentage'     => 'nullable|numeric|min:0',
            'franchisee_id'          => 'nullable|exists:franchisees,id',
            'outlet_owner_name'      => 'required_if:role,outlet_manager|nullable|string|max:255',
            'outlet_location'        => 'required_if:role,outlet_manager|nullable|string|max:255',
            'outlet_address'         => 'required_if:role,outlet_manager|nullable|string|max:1000',
            'outlet_manager_contact' => 'nullable|string|max:20',
            'agreement_date'         => 'required_if:role,outlet_manager|nullable|date',
            'launch_date'            => 'required_if:role,outlet_manager|nullable|date',
            'outlet_status'          => 'required_if:role,outlet_manager|nullable|string|in:upcoming,active,inactive,temporarily_closed',
        ]);

        $isOutletManager = $request->role === 'outlet_manager';
        $resolvedStatus = $isOutletManager
            ? ($request->outlet_status === 'active' ? 'active' : 'inactive')
            : $request->status;

        $user = User::create([
            'name'                   => $request->name,
            'email'                  => $request->email,
            'phone'                  => $request->phone,
            'alternate_phone'        => $isOutletManager ? $request->alternate_phone : null,
            'password'               => Hash::make($request->password),
            'role'                   => $request->role,
            'franchisee_id'          => $isOutletManager ? $request->franchisee_id : null,
            'outlet_owner_name'      => $isOutletManager ? $request->outlet_owner_name : null,
            'outlet_location'        => $isOutletManager ? $request->outlet_location : null,
            'outlet_address'         => $isOutletManager ? $request->outlet_address : null,
            'outlet_manager_contact' => $isOutletManager ? $request->outlet_manager_contact : null,
            'agreement_date'         => $isOutletManager ? $request->agreement_date : null,
            'launch_date'            => $isOutletManager ? $request->launch_date : null,
            'outlet_status'          => $isOutletManager ? $request->outlet_status : null,
            'status'                 => $resolvedStatus,
        ]);

        if ($request->role === 'franchisee') {
            Franchisee::create([
                'user_id'            => $user->id,
                'center_name'        => $request->input('center_name', $request->name . "'s Center"),
                'address'            => $request->input('address', 'Pending Setup'),
                'city'               => $request->input('city', 'Pending Setup'),
                'royalty_percentage' => $request->input('royalty_percentage', 100.0),
                'status'             => 'active',
            ]);
        } elseif ($isOutletManager && !$user->franchisee_id) {
            $franchisee = Franchisee::create([
                'user_id'            => $user->id,
                'center_name'        => $request->outlet_location,
                'address'            => $request->outlet_address,
                'city'               => $request->outlet_location,
                'royalty_percentage' => 0.0,
                'status'             => $request->outlet_status === 'active' ? 'active' : 'inactive',
            ]);
            $user->update(['franchisee_id' => $franchisee->id]);
        } elseif ($request->role === 'washer') {
            $washer = Washer::create([
                'user_id'       => $user->id,
                'franchisee_id' => $request->franchisee_id,
                'status'        => $request->status === 'suspended' ? 'inactive' : 'active',
            ]);

            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\WasherWelcomeMail($washer));
            } catch (\Throwable $e) {
                Log::warning('Washer welcome email could not be sent: ' . $e->getMessage());
            }
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'User created successfully',
            'user'    => $user->load(['franchisee', 'assignedFranchisee', 'washer.franchisee']),
        ], 201);
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $request->validate([
            'name'                   => 'required|string|max:255',
            'email'                  => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone'                  => 'required_if:role,outlet_manager|nullable|string|max:20',
            'alternate_phone'        => 'nullable|string|max:20',
            'role'                   => 'required|string|in:super_admin,admin,franchisee,washer,outlet_manager,customer',
            'status'                 => 'required_unless:role,outlet_manager|nullable|string|in:active,inactive,suspended',
            'royalty_percentage'     => 'nullable|numeric|min:0',
            'franchisee_id'          => 'nullable|exists:franchisees,id',
            'outlet_owner_name'      => 'required_if:role,outlet_manager|nullable|string|max:255',
            'outlet_location'        => 'required_if:role,outlet_manager|nullable|string|max:255',
            'outlet_address'         => 'required_if:role,outlet_manager|nullable|string|max:1000',
            'outlet_manager_contact' => 'nullable|string|max:20',
            'agreement_date'         => 'required_if:role,outlet_manager|nullable|date',
            'launch_date'            => 'required_if:role,outlet_manager|nullable|date',
            'outlet_status'          => 'required_if:role,outlet_manager|nullable|string|in:upcoming,active,inactive,temporarily_closed',
        ]);

        $isOutletManager = $request->role === 'outlet_manager';
        $resolvedStatus = $isOutletManager
            ? ($request->outlet_status === 'active' ? 'active' : 'inactive')
            : $request->status;

        $resolvedFranchiseeId = $isOutletManager
            ? ($request->filled('franchisee_id') ? $request->franchisee_id : $user->franchisee_id)
            : null;

        $user->update([
            'name'                   => $request->name,
            'email'                  => $request->email,
            'phone'                  => $request->phone,
            'alternate_phone'        => $isOutletManager ? $request->alternate_phone : null,
            'role'                   => $request->role,
            'franchisee_id'          => $resolvedFranchiseeId,
            'outlet_owner_name'      => $isOutletManager ? $request->outlet_owner_name : null,
            'outlet_location'        => $isOutletManager ? $request->outlet_location : null,
            'outlet_address'         => $isOutletManager ? $request->outlet_address : null,
            'outlet_manager_contact' => $isOutletManager ? $request->outlet_manager_contact : null,
            'agreement_date'         => $isOutletManager ? $request->agreement_date : null,
            'launch_date'            => $isOutletManager ? $request->launch_date : null,
            'outlet_status'          => $isOutletManager ? $request->outlet_status : null,
            'status'                 => $resolvedStatus,
        ]);

        if ($request->role === 'franchisee' && $user->franchisee) {
            $user->franchisee->update([
                'center_name'        => $request->input('center_name', $user->franchisee->center_name),
                'address'            => $request->input('address', $user->franchisee->address),
                'city'               => $request->input('city', $user->franchisee->city),
                'royalty_percentage' => $request->input('royalty_percentage', $user->franchisee->royalty_percentage),
                'status'             => in_array($request->status, ['active', 'inactive', 'suspended']) ? $request->status : $user->franchisee->status,
            ]);
        } elseif ($isOutletManager) {
            $outletCenterStatus = $request->outlet_status === 'active' ? 'active' : 'inactive';
            if ($user->franchisee) {
                $user->franchisee->update([
                    'center_name' => $request->outlet_location,
                    'address'     => $request->outlet_address,
                    'city'        => $request->outlet_location,
                    'status'      => $outletCenterStatus,
                ]);
            } elseif (!$user->franchisee_id && $request->filled('outlet_location')) {
                $franchisee = Franchisee::create([
                    'user_id'            => $user->id,
                    'center_name'        => $request->outlet_location,
                    'address'            => $request->outlet_address,
                    'city'               => $request->outlet_location,
                    'royalty_percentage' => 0.0,
                    'status'             => $outletCenterStatus,
                ]);
                $user->update(['franchisee_id' => $franchisee->id]);
            }
        } elseif ($request->role === 'washer') {
            Washer::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'franchisee_id' => $request->franchisee_id,
                    'status'        => $request->status === 'suspended' ? 'inactive' : 'active',
                ]
            );
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'User updated successfully',
            'user'    => $user->load(['franchisee', 'assignedFranchisee', 'washer.franchisee']),
        ]);
    }

    public function deleteUser($id)
    {
        $user = User::findOrFail($id);
        if ($user->role === 'super_admin') {
            return response()->json(['status' => 'error', 'message' => 'Super Admin cannot be deleted'], 400);
        }
        $user->delete();
        return response()->json(['status' => 'success', 'message' => 'User deleted successfully']);
    }

    public function resetUserPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if (empty($user->email)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This user account does not have a registered email address.',
            ], 422);
        }

        try {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            $status = Password::broker()->sendResetLink(['email' => $user->email]);

            if ($status === Password::RESET_LINK_SENT) {
                return response()->json([
                    'status'  => 'success',
                    'message' => 'Password reset link sent to ' . $user->email . ' successfully. The link will expire in 10 minutes.',
                ]);
            }

            return response()->json([
                'status'  => 'error',
                'message' => __($status),
            ], 400);
        } catch (\Throwable $e) {
            Log::error('Password reset email failed for ' . $user->email . ': ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to send password reset email: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ─── Orders ──────────────────────────────────────────────────

    public function getOrders(Request $request)
    {
        $orders = Booking::confirmedOrder()
            ->with(['customer:id,name,phone,email,address', 'vehicle', 'franchisee', 'package', 'washer.user'])
            ->orderByRaw("CASE WHEN status IN ('pending', 'assigned', 'ongoing', 'postponed') AND booking_date >= CURDATE() THEN 0 ELSE 1 END ASC")
            ->orderByRaw("CASE WHEN status IN ('pending', 'assigned', 'ongoing', 'postponed') AND booking_date >= CURDATE() THEN booking_date END ASC")
            ->orderByRaw("CASE WHEN status IN ('pending', 'assigned', 'ongoing', 'postponed') AND booking_date >= CURDATE() THEN STR_TO_DATE(TRIM(SUBSTRING_INDEX(slot_time, '-', 1)), '%h:%i %p') END ASC")
            ->orderBy('booking_date', 'desc')
            ->orderByRaw("STR_TO_DATE(TRIM(SUBSTRING_INDEX(slot_time, '-', 1)), '%h:%i %p') DESC")
            ->orderBy('id', 'desc')
            ->get();
        return response()->json($orders);
    }

    public function modifyOrder(Request $request, $id)
    {
        if (!$request->user() || $request->user()->role !== 'super_admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Only super admin users can edit wash bookings.',
            ], 403);
        }

        $booking = Booking::findOrFail($id);

        if ($booking->status === 'completed' || $booking->status === 'cancelled') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Completed or cancelled wash bookings cannot be edited.',
            ], 422);
        }

        $request->validate([
            'franchisee_id'  => 'nullable|exists:franchisees,id',
            'washer_id'      => 'nullable|exists:washers,id',
            'booking_date'   => 'nullable|date|after_or_equal:today',
            'slot_time'      => 'nullable|string',
            'status'         => 'nullable|string|in:pending,assigned,ongoing,completed,cancelled,postponed',
            'payment_status' => 'nullable|string|in:unpaid,paid,partially_paid,pending_payment,failed,refunded',
            'total_price'    => 'nullable|numeric',
            'paid_amount'    => 'nullable|numeric|min:0',
        ]);

        $data = $request->only('franchisee_id', 'washer_id', 'booking_date', 'slot_time', 'status', 'payment_status');
        if ($request->has('total_price')) {
            $data['total_price'] = (float) round($request->total_price);
        }
        if ($request->has('paid_amount')) {
            $data['paid_amount'] = (float) $request->paid_amount;
        }

        $willBePaid = ($request->input('payment_status') === 'paid')
            || ((float) $request->input('paid_amount', $booking->paid_amount ?? 0) >= 99);
        if ($booking->payment_method !== 'manual' && !$booking->isSlotBooked() && !$willBePaid && $request->input('status') !== 'cancelled') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot assign or process an unpaid booking. At least ₹99 advance or full payment is required.',
            ], 422);
        }

        $oldFranchiseeId = $booking->franchisee_id;
        $oldDate = $booking->booking_date;
        $oldSlotTime = $booking->slot_time;

        $booking->update($data);

        if ($booking->payment_status === 'paid' && $booking->paid_amount < $booking->total_price) {
            $booking->paid_amount = (float) round($booking->total_price);
            $booking->save();
        } elseif ($request->payment_status === 'unpaid' && !$request->has('paid_amount')) {
            $booking->paid_amount = 0;
            $booking->save();
        }

        \App\Http\Controllers\BookingController::syncSlotBookings($oldFranchiseeId, $oldDate, $oldSlotTime);
        \App\Http\Controllers\BookingController::syncSlotBookings($booking->franchisee_id, $booking->booking_date, $booking->slot_time);

        if ($booking->status === 'completed') {
            \App\Services\BookingNotificationService::sendBookingCompletedNotifications($booking);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Order modified successfully',
            'booking' => $booking->load(['customer', 'vehicle', 'franchisee', 'washer.user']),
        ]);
    }

    // ─── Slots ───────────────────────────────────────────────────

    public function getSlots(Request $request)
    {
        $slots = Slot::with('franchisee')->orderBy('date', 'desc')->get();
        return response()->json($slots);
    }

    public function saveSlotConfig(Request $request)
    {
        $request->validate([
            'franchisee_id' => 'required|exists:franchisees,id',
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'time_ranges'   => 'required|array|min:1',
            'time_ranges.*' => 'required|string',
            'max_bookings'  => 'required|integer|min:1',
        ]);

        $createdSlots = [];
        $start = Carbon::parse($request->start_date);
        $end = Carbon::parse($request->end_date);

        for ($date = $start; $date->lte($end); $date->addDay()) {
            $dateString = $date->format('Y-m-d');
            foreach ($request->time_ranges as $time_range) {
                $slot = Slot::updateOrCreate(
                    ['franchisee_id' => $request->franchisee_id, 'date' => $dateString, 'time_range' => $time_range],
                    ['max_bookings'  => $request->max_bookings]
                );
                $createdSlots[] = $slot;
            }
        }

        return response()->json(['status' => 'success', 'message' => 'Slot configs saved.', 'slots' => $createdSlots]);
    }

    public function updateSlot(Request $request, $id)
    {
        $slot = Slot::findOrFail($id);
        $request->validate([
            'max_bookings' => 'nullable|integer|min:1',
            'status'       => 'nullable|in:active,inactive',
        ]);
        $slot->update($request->only('max_bookings', 'status'));
        return response()->json(['status' => 'success', 'message' => 'Slot updated.', 'slot' => $slot]);
    }

    // ─── Coupons ─────────────────────────────────────────────────

    public function getCoupons()
    {
        return response()->json(Coupon::orderBy('created_at', 'desc')->get());
    }

    public function createCoupon(Request $request)
    {
        $request->validate([
            'code'           => 'required|string|unique:coupons,code',
            'discount_type'  => 'required|string|in:fixed,percentage',
            'discount_value' => 'required|numeric|min:0',
            'vehicle_type'   => 'nullable|string',
            'expires_at'     => 'nullable|date',
        ]);

        $coupon = Coupon::create([
            'code'           => strtoupper($request->code),
            'discount_type'  => $request->discount_type,
            'discount_value' => $request->discount_value,
            'vehicle_type'   => $request->vehicle_type ?: 'all',
            'expires_at'     => $request->expires_at,
            'status'         => 'active',
        ]);

        return response()->json(['status' => 'success', 'message' => 'Coupon created.', 'coupon' => $coupon], 201);
    }

    public function deleteCoupon($id)
    {
        Coupon::findOrFail($id)->delete();
        return response()->json(['status' => 'success', 'message' => 'Coupon deleted.']);
    }

    // ─── Reports ─────────────────────────────────────────────────

    /**
     * Split a booking's received payment into online and offline amounts.
     */
    protected function splitBookingReceivedAmounts(Booking $booking): array
    {
        if ($booking->payment_status === 'paid') {
            $received = (float) ($booking->paid_amount > 0 ? $booking->paid_amount : $booking->total_price);
        } elseif ($booking->payment_status === 'partially_paid') {
            $received = max(0.0, (float) ($booking->paid_amount ?? 0));
        } else {
            $received = 0.0;
        }

        if ($received <= 0) {
            return ['online' => 0.0, 'offline' => 0.0, 'received' => 0.0];
        }

        if (in_array($booking->payment_method, ['online', 'subscription'], true)) {
            return [
                'online'   => round($received, 2),
                'offline'  => 0.0,
                'received' => round($received, 2),
            ];
        }

        $hasOnlineAdvance = ($booking->payment_type === 'partial') || !empty($booking->cashfree_payment_id);
        if ($hasOnlineAdvance) {
            $advance = (float) ($booking->advance_amount > 0 ? $booking->advance_amount : 99.0);
            $online = min($received, $advance);
            $offline = max(0.0, $received - $online);

            return [
                'online'   => round($online, 2),
                'offline'  => round($offline, 2),
                'received' => round($received, 2),
            ];
        }

        return [
            'online'   => 0.0,
            'offline'  => round($received, 2),
            'received' => round($received, 2),
        ];
    }

    public function getReports(Request $request)
    {
        $franchiseeId = $request->input('franchisee_id');
        $startDate    = $request->input('start_date');
        $endDate      = $request->input('end_date');
        $paymentMode  = strtolower(trim((string) $request->input('payment_mode', '')));
        if (!in_array($paymentMode, ['online', 'offline'], true)) {
            $paymentMode = '';
        }

        $query = Booking::with('franchisee')->where('status', 'completed');
        if ($franchiseeId) $query->where('franchisee_id', $franchiseeId);
        if ($startDate)    $query->whereDate('booking_date', '>=', $startDate);
        if ($endDate)      $query->whereDate('booking_date', '<=', $endDate);

        $bookings = $query->get();

        $totalRevenue    = 0.0;
        $onlineReceived  = 0.0;
        $offlineReceived = 0.0;
        $totalBookings   = 0;
        $grouped         = [];

        foreach ($bookings as $booking) {
            $split = $this->splitBookingReceivedAmounts($booking);

            if ($paymentMode === 'online' && $split['online'] <= 0) {
                continue;
            }
            if ($paymentMode === 'offline' && $split['offline'] <= 0) {
                continue;
            }

            $bookingRevenue = $paymentMode === 'online'
                ? $split['online']
                : ($paymentMode === 'offline' ? $split['offline'] : (float) $booking->total_price);

            $onlineForRow  = $paymentMode === 'offline' ? 0.0 : $split['online'];
            $offlineForRow = $paymentMode === 'online' ? 0.0 : $split['offline'];

            $totalRevenue    += $bookingRevenue;
            $onlineReceived  += $onlineForRow;
            $offlineReceived += $offlineForRow;
            $totalBookings++;

            $fidKey = $booking->franchisee_id ?? 'system';
            if (!isset($grouped[$fidKey])) {
                $grouped[$fidKey] = [
                    'franchisee_id'    => $booking->franchisee_id,
                    'franchisee'       => $booking->franchisee,
                    'count'            => 0,
                    'revenue'          => 0.0,
                    'online_received'  => 0.0,
                    'offline_received' => 0.0,
                    'royalty'          => 0.0,
                ];
            }

            $grouped[$fidKey]['count']++;
            $grouped[$fidKey]['revenue']          += $bookingRevenue;
            $grouped[$fidKey]['online_received']  += $onlineForRow;
            $grouped[$fidKey]['offline_received'] += $offlineForRow;
        }

        $franchiseeStats = collect(array_values($grouped))->map(function ($stat) {
            $rate = $stat['franchisee'] ? (float) $stat['franchisee']->royalty_percentage : 0.0;
            $stat['revenue']          = round($stat['revenue'], 2);
            $stat['online_received']  = round($stat['online_received'], 2);
            $stat['offline_received'] = round($stat['offline_received'], 2);
            $stat['royalty']          = $stat['count'] * $rate;
            return $stat;
        });

        return response()->json([
            'total_revenue'          => round($totalRevenue, 2),
            'online_received'        => round($onlineReceived, 2),
            'offline_received'       => round($offlineReceived, 2),
            'total_received'         => round($onlineReceived + $offlineReceived, 2),
            'total_bookings'         => $totalBookings,
            'total_royalty_earnings' => $franchiseeStats->sum('royalty'),
            'franchisee_breakdown'   => $franchiseeStats,
        ]);
    }

    // ─── Franchise Management ────────────────────────────────────

    public function getFranchisees()
    {
        $franchisees = Franchisee::whereHas('user', function ($q) {
                $q->where('role', 'franchisee');
            })
            ->with('user:id,name,email,phone,status')
            ->withCount(['bookings as total_orders', 'bookings as completed_orders' => function($q) {
                $q->where('status', 'completed');
            }])
            ->withSum(['bookings as total_revenue' => function($q) {
                $q->where('status', 'completed');
            }], 'total_price')
            ->get();

        return response()->json($franchisees);
    }

    public function updateFranchiseeStatus(Request $request, $id)
    {
        $franchisee = Franchisee::findOrFail($id);
        $request->validate(['status' => 'required|in:active,inactive,pending,suspended,rejected']);
        $franchisee->update(['status' => $request->status]);

        if ($franchisee->user) {
            if ($request->status === 'suspended' || $request->status === 'rejected') {
                $franchisee->user->update(['status' => 'suspended']);
            } else {
                // For 'inactive', 'active', 'pending': user status is active so they can log in
                $franchisee->user->update(['status' => 'active']);
            }
        }

        return response()->json([
            'status'     => 'success',
            'message'    => 'Franchise status updated.',
            'franchisee' => $franchisee->load('user:id,name,email,phone,status')
        ]);
    }

    public function renewAgreement(Request $request, $id)
    {
        $franchisee = Franchisee::findOrFail($id);
        $request->validate(['agreement_expires_at' => 'required|date']);
        $franchisee->update(['agreement_expires_at' => $request->agreement_expires_at]);
        return response()->json(['status' => 'success', 'message' => 'Agreement renewed.', 'franchisee' => $franchisee]);
    }

    public function uploadDocument(Request $request, $id)
    {
        try {
            $franchisee = Franchisee::findOrFail($id);

            // Check if POST was truncated due to PHP post_max_size
            if (empty($_FILES) && empty($request->all()) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
                $postMax = ini_get('post_max_size');
                return response()->json([
                    'status'  => 'error',
                    'message' => "The uploaded file exceeds the PHP post_max_size limit ({$postMax}). Please increase post_max_size and upload_max_filesize on the server (e.g. 50M) or upload a smaller file."
                ], 422);
            }

            // Check if any uploaded file failed due to PHP upload_max_filesize
            $allUploadedFiles = $request->allFiles();
            foreach ($allUploadedFiles as $fileGroup) {
                $fileList = is_array($fileGroup) ? $fileGroup : [$fileGroup];
                foreach ($fileList as $f) {
                    if ($f && !$f->isValid()) {
                        $uploadMax = ini_get('upload_max_filesize');
                        $errCode = $f->getError();
                        if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
                            return response()->json([
                                'status'  => 'error',
                                'message' => "File '{$f->getClientOriginalName()}' exceeds the PHP upload limit ({$uploadMax}). Please increase upload_max_filesize in php.ini on the server (e.g. 50M) or upload a smaller file."
                            ], 422);
                        }
                    }
                }
            }

            $request->validate([
                'document'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
                'documents'   => 'nullable|array',
                'documents.*' => 'file|mimes:pdf,jpg,jpeg,png|max:20480',
            ], [
                'documents.*.max'   => 'Each document must not exceed 20MB in size.',
                'documents.*.mimes' => 'Each document must be a PDF, JPG, JPEG, or PNG file.',
            ]);

            $files = [];
            if ($request->hasFile('documents')) {
                $files = $request->file('documents');
            } elseif ($request->hasFile('document')) {
                $files = [$request->file('document')];
            }

            if (empty($files)) {
                return response()->json(['status' => 'error', 'message' => 'Please select at least one document to upload.'], 422);
            }

            // Ensure destination directories exist and are writable
            $targetDir = public_path('franchise_documents');
            $storageTargetDir = storage_path('app/public/franchise_documents');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }
            if (file_exists($targetDir)) {
                @chmod($targetDir, 0777);
            }
            if (!file_exists($storageTargetDir)) {
                @mkdir($storageTargetDir, 0777, true);
            }
            if (file_exists($storageTargetDir)) {
                @chmod($storageTargetDir, 0777);
            }

            // Auto-heal: Ensure `documents` JSON column exists on franchisees table
            if (!Schema::hasColumn('franchisees', 'documents')) {
                try {
                    Schema::table('franchisees', function (Blueprint $table) {
                        $table->json('documents')->nullable()->after('document_path');
                    });
                } catch (\Throwable $colEx) {
                    Log::warning('Could not auto-add documents column: ' . $colEx->getMessage());
                }
            }

            $existingDocs = is_array($franchisee->documents) ? $franchisee->documents : [];
            if (empty($existingDocs) && !empty($franchisee->document_path)) {
                $existingDocs[] = [
                    'id'          => 'legacy_1',
                    'name'        => basename($franchisee->document_path),
                    'path'        => $franchisee->document_path,
                    'uploaded_at' => now()->toDateTimeString(),
                ];
            }

            $uploadedDocs = [];
            foreach ($files as $file) {
                $filename = time() . '_' . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName());
                $file->move($targetDir, $filename);
                @chmod($targetDir . '/' . $filename, 0666);
                @copy($targetDir . '/' . $filename, $storageTargetDir . '/' . $filename);
                @chmod($storageTargetDir . '/' . $filename, 0666);

                $uploadedDocs[] = [
                    'id'          => uniqid('doc_'),
                    'name'        => $file->getClientOriginalName(),
                    'path'        => 'franchise_documents/' . $filename,
                    'uploaded_at' => now()->toDateTimeString(),
                    'size'        => @filesize($targetDir . '/' . $filename) ?: null,
                ];
            }

            $allDocs = array_merge($existingDocs, $uploadedDocs);
            $firstPath = !empty($allDocs) ? $allDocs[0]['path'] : null;

            if (Schema::hasColumn('franchisees', 'documents')) {
                $franchisee->documents = $allDocs;
            }
            $franchisee->document_path = $firstPath;
            $franchisee->save();

            return response()->json([
                'status'     => 'success',
                'message'    => count($uploadedDocs) . ' document(s) uploaded successfully.',
                'franchisee' => $franchisee->fresh(),
                'documents'  => $allDocs,
            ]);
        } catch (\Throwable $e) {
            Log::error('Upload document error on franchisee #' . $id . ': ' . $e->getMessage(), [
                'exception' => $e
            ]);
            return response()->json([
                'status'  => 'error',
                'message' => 'Upload failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function downloadDocument(Request $request, $id)
    {
        return $this->handleDocumentServe($request, $id, false);
    }

    public function viewDocument(Request $request, $id)
    {
        return $this->handleDocumentServe($request, $id, true);
    }

    protected function handleDocumentServe(Request $request, $id, bool $inline = false)
    {
        try {
            $franchisee = Franchisee::findOrFail($id);
            $docId = $request->query('doc_id');
            $docPath = $request->query('path');

            $doc = null;
            $docs = is_array($franchisee->documents) ? $franchisee->documents : [];
            foreach ($docs as $d) {
                if (($docId && isset($d['id']) && (string)$d['id'] === (string)$docId) ||
                    ($docPath && isset($d['path']) && $d['path'] === $docPath)) {
                    $doc = $d;
                    break;
                }
            }

            if (!$doc && !empty($franchisee->document_path)) {
                if (!$docId || $docId === 'legacy_1' || $docPath === $franchisee->document_path) {
                    $doc = [
                        'name' => basename($franchisee->document_path),
                        'path' => $franchisee->document_path,
                    ];
                }
            }

            $rawPath = $doc['path'] ?? $docPath;
            if (!$rawPath) {
                return response()->json(['status' => 'error', 'message' => 'No document specified.'], 400);
            }

            $cleanPath = ltrim($rawPath, '/');
            $filename = basename($cleanPath);

            // Search across all candidate storage locations
            $candidates = [
                public_path($cleanPath),
                public_path('franchise_documents/' . $filename),
                storage_path('app/public/' . $cleanPath),
                storage_path('app/public/franchise_documents/' . $filename),
                storage_path('app/' . $cleanPath),
                base_path($cleanPath),
            ];

            $resolvedFile = null;
            foreach ($candidates as $candidate) {
                if (file_exists($candidate) && is_file($candidate)) {
                    $resolvedFile = $candidate;
                    break;
                }
            }

            if (!$resolvedFile) {
                $docDisplayName = $doc['name'] ?? $filename;
                return response()->json([
                    'status'  => 'error',
                    'message' => "Document '{$docDisplayName}' was not found on the server. Please re-upload this document.",
                ], 404);
            }

            $downloadName = $doc['name'] ?? $filename;
            if (!str_contains($downloadName, '.')) {
                $ext = pathinfo($resolvedFile, PATHINFO_EXTENSION);
                if ($ext) $downloadName .= '.' . $ext;
            }

            $mime = mime_content_type($resolvedFile) ?: 'application/octet-stream';
            $headers = [
                'Content-Type'   => $mime,
                'Content-Length' => filesize($resolvedFile),
                'Cache-Control'  => 'no-cache, private',
            ];

            if ($inline) {
                $headers['Content-Disposition'] = 'inline; filename="' . addslashes($downloadName) . '"';
                return response()->file($resolvedFile, $headers);
            }

            return response()->download($resolvedFile, $downloadName, $headers);
        } catch (\Throwable $e) {
            Log::error('Download document error on franchisee #' . $id . ': ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Failed to download document: ' . $e->getMessage()], 500);
        }
    }

    public function serveFranchiseDocument(Request $request, $filename)
    {
        $cleanFilename = basename($filename);
        $candidates = [
            public_path('franchise_documents/' . $cleanFilename),
            storage_path('app/public/franchise_documents/' . $cleanFilename),
            storage_path('app/' . $cleanFilename),
        ];

        $resolvedFile = null;
        foreach ($candidates as $cand) {
            if (file_exists($cand) && is_file($cand)) {
                $resolvedFile = $cand;
                break;
            }
        }

        if (!$resolvedFile) {
            return response()->json(['status' => 'error', 'message' => "File '{$cleanFilename}' was not found on the server."], 404);
        }

        $mime = mime_content_type($resolvedFile) ?: 'application/octet-stream';
        $isDownload = $request->has('download') || $request->query('download') == '1';

        if ($isDownload) {
            return response()->download($resolvedFile, $cleanFilename, [
                'Content-Type'  => $mime,
                'Cache-Control' => 'no-cache, private',
            ]);
        }

        return response()->file($resolvedFile, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . addslashes($cleanFilename) . '"',
            'Cache-Control'       => 'no-cache, private',
        ]);
    }

    public function deleteDocument(Request $request, $id, $docId = null)
    {
        try {
            $franchisee = Franchisee::findOrFail($id);
            $targetDocId = $docId ?: $request->input('doc_id');

            $existingDocs = is_array($franchisee->documents) ? $franchisee->documents : [];
            if (empty($existingDocs) && !empty($franchisee->document_path)) {
                $existingDocs[] = [
                    'id'   => 'legacy_1',
                    'name' => basename($franchisee->document_path),
                    'path' => $franchisee->document_path,
                ];
            }

            if ($targetDocId) {
                // Delete only the specified document
                $remainingDocs = [];
                foreach ($existingDocs as $doc) {
                    if (($doc['id'] ?? '') === $targetDocId || ($doc['path'] ?? '') === $targetDocId) {
                        if (!empty($doc['path'])) {
                            $clean = ltrim($doc['path'], '/');
                            $bname = basename($clean);
                            if (file_exists(public_path($clean))) { @unlink(public_path($clean)); }
                            if (file_exists(storage_path('app/public/' . $clean))) { @unlink(storage_path('app/public/' . $clean)); }
                            if (file_exists(public_path('franchise_documents/' . $bname))) { @unlink(public_path('franchise_documents/' . $bname)); }
                            if (file_exists(storage_path('app/public/franchise_documents/' . $bname))) { @unlink(storage_path('app/public/franchise_documents/' . $bname)); }
                        }
                    } else {
                        $remainingDocs[] = $doc;
                    }
                }
                if (Schema::hasColumn('franchisees', 'documents')) {
                    $franchisee->documents = array_values($remainingDocs);
                }
                $franchisee->document_path = !empty($remainingDocs) ? $remainingDocs[0]['path'] : null;
                $franchisee->save();
            } else {
                // Delete all documents
                foreach ($existingDocs as $doc) {
                    if (!empty($doc['path'])) {
                        $clean = ltrim($doc['path'], '/');
                        $bname = basename($clean);
                        if (file_exists(public_path($clean))) { @unlink(public_path($clean)); }
                        if (file_exists(storage_path('app/public/' . $clean))) { @unlink(storage_path('app/public/' . $clean)); }
                        if (file_exists(public_path('franchise_documents/' . $bname))) { @unlink(public_path('franchise_documents/' . $bname)); }
                        if (file_exists(storage_path('app/public/franchise_documents/' . $bname))) { @unlink(storage_path('app/public/franchise_documents/' . $bname)); }
                    }
                }
                if ($franchisee->document_path) {
                    $clean = ltrim($franchisee->document_path, '/');
                    if (file_exists(public_path($clean))) { @unlink(public_path($clean)); }
                    if (file_exists(storage_path('app/public/' . $clean))) { @unlink(storage_path('app/public/' . $clean)); }
                }
                if (Schema::hasColumn('franchisees', 'documents')) {
                    $franchisee->documents = [];
                }
                $franchisee->document_path = null;
                $franchisee->save();
            }

            return response()->json([
                'status'     => 'success',
                'message'    => 'Document removed successfully.',
                'franchisee' => $franchisee->fresh(),
                'documents'  => $franchisee->fresh()->documents,
            ]);
        } catch (\Throwable $e) {
            Log::error('Delete document error on franchisee #' . $id . ': ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete document: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ─── Package Management ──────────────────────────────────────

    public function getPackages()
    {
        return response()->json(ServicePackage::onlySubscriptions()->orderBy('vehicle_type')->get());
    }

    public function createPackage(Request $request)
    {
        $request->validate([
            'name'           => 'required|string|max:255',
            'description'    => 'nullable|string',
            'vehicle_type'   => 'required|string|in:hatchback,sedan,suv,luxury,commercial,bus,volvo_bus',
            'price'          => 'required|numeric|min:0',
            'frequency_days' => 'required|integer|min:0',
            'max_bookings'   => 'required|integer|min:1',
        ]);

        $data = $request->only('name', 'description', 'vehicle_type', 'price', 'frequency_days', 'max_bookings');
        $data['is_subscription'] = true;
        $data['is_addon'] = false;

        $package = ServicePackage::create($data);

        return response()->json(['status' => 'success', 'message' => 'Package created.', 'package' => $package], 201);
    }

    public function updatePackage(Request $request, $id)
    {
        $package = ServicePackage::findOrFail($id);
        $request->validate([
            'name'           => 'nullable|string|max:255',
            'description'    => 'nullable|string',
            'vehicle_type'   => 'nullable|string|in:hatchback,sedan,suv,luxury,commercial,bus,volvo_bus',
            'price'          => 'nullable|numeric|min:0',
            'frequency_days' => 'nullable|integer|min:0',
            'max_bookings'   => 'nullable|integer|min:1',
        ]);

        $data = $request->only('name', 'description', 'vehicle_type', 'price', 'frequency_days', 'max_bookings');
        $data['is_subscription'] = true;
        $package->update($data);
        return response()->json(['status' => 'success', 'message' => 'Package updated.', 'package' => $package]);
    }

    public function deletePackage($id)
    {
        ServicePackage::findOrFail($id)->delete();
        return response()->json(['status' => 'success', 'message' => 'Package deleted.']);
    }

    // ─── Referral Network ────────────────────────────────────────

    public function getReferrals()
    {
        $users = User::whereNotNull('referred_by')
            ->with([
                'referrer:id,name,email,phone,referral_code',
                'bookings' => function($q) { $q->where('status', 'completed'); }
            ])
            ->select('id', 'name', 'email', 'phone', 'referral_code', 'status', 'referred_by', 'e_points', 'pending_epoints', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($u) {
                $u->total_completed = $u->bookings->count();
                $u->epoint_status   = $u->total_completed > 0 ? 'confirmed' : 'pending';
                unset($u->bookings);
                return $u;
            });

        $topReferrers = User::withCount('referrals')
            ->orderBy('referrals_count', 'desc')
            ->limit(10)
            ->get(['id', 'name', 'email', 'phone', 'referral_code', 'e_points']);

        return response()->json([
            'total_referrals'  => $users->count(),
            'confirmed'        => $users->where('epoint_status', 'confirmed')->count(),
            'pending'          => $users->where('epoint_status', 'pending')->count(),
            'referral_list'    => $users,
            'top_referrers'    => $topReferrers,
        ]);
    }

    // ─── Support Tickets ─────────────────────────────────────────

    public function getTickets()
    {
        $tickets = SupportTicket::with('customer:id,name,email,phone')
            ->orderBy('created_at', 'desc')
            ->get();
        return response()->json($tickets);
    }

    public function storeTicket(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'body'    => 'required|string',
            'image'   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = 'ticket_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/tickets');
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }
            if (File::exists($destinationPath) && !is_writable($destinationPath)) {
                @chmod($destinationPath, 0777);
            }
            $file->move($destinationPath, $filename);
            $imagePath = '/uploads/tickets/' . $filename;
        }

        $ticket = SupportTicket::create([
            'customer_id' => $request->user()->id,
            'subject'     => $request->subject,
            'body'        => $request->body,
            'image'       => $imagePath,
            'status'      => 'open',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Support ticket created successfully.',
            'ticket'  => $ticket->load('customer:id,name,email,phone'),
        ], 201);
    }

    public function updateTicket(Request $request, $id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $request->validate([
            'status'      => 'nullable|in:open,in_progress,closed',
            'admin_reply' => 'nullable|string',
            'reply_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
        ]);

        $data = [];
        if ($request->has('status')) {
            $data['status'] = $request->input('status');
        }
        if ($request->filled('admin_reply')) {
            $data['admin_reply'] = $request->admin_reply;
            $data['replied_at']  = now();
        }
        if ($request->hasFile('reply_image')) {
            $file = $request->file('reply_image');
            $filename = 'reply_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/tickets');
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }
            if (File::exists($destinationPath) && !is_writable($destinationPath)) {
                @chmod($destinationPath, 0777);
            }
            $file->move($destinationPath, $filename);
            $data['reply_image'] = '/uploads/tickets/' . $filename;
        }

        $ticket->update($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'Ticket updated.',
            'ticket'  => $ticket->load('customer:id,name,email,phone'),
        ]);
    }
}
