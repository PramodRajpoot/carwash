<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Expense;
use App\Models\Franchisee;
use App\Models\Subscription;
use App\Models\Coupon;
use App\Models\RoyaltyPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FranchiseeController extends Controller
{
    protected function getFranchisee(Request $request): Franchisee
    {
        return Franchisee::where('user_id', $request->user()->id)->firstOrFail();
    }

    public function dashboard(Request $request)
    {
        $franchisee = $this->getFranchisee($request);

        $now = Carbon::now();

        $daily   = Booking::where('franchisee_id', $franchisee->id)->where('status', 'completed')->whereDate('booking_date', $now->toDateString())->sum('total_price');
        $weekly  = Booking::where('franchisee_id', $franchisee->id)->where('status', 'completed')->whereBetween('booking_date', [$now->copy()->startOfWeek()->toDateString(), $now->copy()->endOfWeek()->toDateString()])->sum('total_price');
        $monthly = Booking::where('franchisee_id', $franchisee->id)->where('status', 'completed')->whereYear('booking_date', $now->year)->whereMonth('booking_date', $now->month)->sum('total_price');
        $yearly  = Booking::where('franchisee_id', $franchisee->id)->where('status', 'completed')->whereYear('booking_date', $now->year)->sum('total_price');

        $totalOrders     = Booking::where('franchisee_id', $franchisee->id)->whereIn('payment_status', ['paid', 'partially_paid'])->count();
        $pendingOrders   = Booking::where('franchisee_id', $franchisee->id)->whereIn('payment_status', ['paid', 'partially_paid'])->whereIn('status', ['pending', 'assigned'])->count();
        $completedOrders = Booking::where('franchisee_id', $franchisee->id)->whereIn('payment_status', ['paid', 'partially_paid'])->where('status', 'completed')->count();

        // Active subscriptions for customers who have bookings or subscription schedules at this franchise
        $customerIds = Booking::where('franchisee_id', $franchisee->id)
            ->distinct()
            ->pluck('customer_id');
        $activeSubscriptions = Subscription::where('status', 'active')
            ->where(function ($q) use ($franchisee, $customerIds) {
                $q->where('schedules->franchisee_id', $franchisee->id)
                  ->orWhereIn('customer_id', $customerIds);
            })
            ->count();

        // Upcoming royalty
        $upcomingRoyalty = RoyaltyPayment::where('franchisee_id', $franchisee->id)
            ->where('status', '!=', 'paid')
            ->orderBy('due_date', 'asc')
            ->first();

        $royaltyAlert = false;
        if ($upcomingRoyalty) {
            $daysUntilDue = Carbon::now()->diffInDays(Carbon::parse($upcomingRoyalty->due_date), false);
            $royaltyAlert = $daysUntilDue <= 7;
        }

        $assignedTimeRanges = \App\Models\Slot::where('franchisee_id', $franchisee->id)
            ->select('time_range')
            ->distinct()
            ->pluck('time_range')
            ->toArray();

        $upcomingSlots = \App\Models\Slot::where('franchisee_id', $franchisee->id)
            ->whereDate('date', '>=', $now->toDateString())
            ->orderBy('date', 'asc')
            ->orderBy('time_range', 'asc')
            ->get();

        return response()->json([
            'franchisee'          => $franchisee,
            'assigned_slots'      => $assignedTimeRanges,
            'upcoming_slots'      => $upcomingSlots,
            'revenue'             => compact('daily', 'weekly', 'monthly', 'yearly'),
            'total_orders'        => $totalOrders,
            'pending_orders'      => $pendingOrders,
            'completed_orders'    => $completedOrders,
            'active_subscriptions' => $activeSubscriptions,
            'upcoming_royalty'    => $upcomingRoyalty,
            'royalty_alert'       => $royaltyAlert,
        ]);
    }

    public function getOrders(Request $request)
    {
        $franchisee = $this->getFranchisee($request);

        $orders = Booking::where('franchisee_id', $franchisee->id)
            ->confirmedOrder()
            ->with(['customer:id,name,phone,email,address', 'vehicle', 'package', 'washer.user'])
            ->orderByRaw("CASE WHEN status IN ('pending', 'assigned', 'ongoing', 'postponed') AND booking_date >= CURDATE() THEN 0 ELSE 1 END ASC")
            ->orderByRaw("CASE WHEN status IN ('pending', 'assigned', 'ongoing', 'postponed') AND booking_date >= CURDATE() THEN booking_date END ASC")
            ->orderByRaw("CASE WHEN status IN ('pending', 'assigned', 'ongoing', 'postponed') AND booking_date >= CURDATE() THEN STR_TO_DATE(TRIM(SUBSTRING_INDEX(slot_time, '-', 1)), '%h:%i %p') END ASC")
            ->orderBy('booking_date', 'desc')
            ->orderByRaw("STR_TO_DATE(TRIM(SUBSTRING_INDEX(slot_time, '-', 1)), '%h:%i %p') DESC")
            ->orderBy('id', 'desc')
            ->get();

        return response()->json($orders);
    }

    public function updateBookingStatus(Request $request, $id)
    {
        $franchisee = $this->getFranchisee($request);

        $booking = Booking::where('franchisee_id', $franchisee->id)->findOrFail($id);

        if ($booking->status === 'completed' || $booking->status === 'cancelled') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Completed or cancelled wash bookings cannot be edited.',
            ], 422);
        }

        if ($booking->payment_method !== 'manual' && !$booking->isSlotBooked() && $request->input('status') !== 'cancelled' && $request->input('payment_status') !== 'paid') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot process an unpaid booking. At least ₹99 advance or full payment is required.',
            ], 422);
        }

        $request->validate([
            'status'         => 'required|string|in:pending,assigned,ongoing,completed,cancelled,postponed',
            'washer_id'      => 'nullable|exists:washers,id',
            'payment_status' => 'nullable|string|in:unpaid,paid,partially_paid',
            'postponed_date' => 'nullable|date|after_or_equal:today',
            'postponed_slot' => 'nullable|string',
        ]);

        if ($request->has('washer_id')) {
            if ($request->filled('washer_id')) {
                // Ensure washer belongs to this franchisee and is active
                $washer = \App\Models\Washer::where('id', $request->washer_id)
                    ->where('franchisee_id', $franchisee->id)
                    ->where('status', 'active')
                    ->whereHas('user', function ($q) {
                        $q->where('status', 'active');
                    })
                    ->first();

                if (!$washer) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'The selected washer is not active or not assigned to your center.',
                    ], 422);
                }

                $booking->washer_id = $washer->id;
            } else {
                $booking->washer_id = null;
            }
        }

        if ($request->filled('payment_status')) {
            $booking->payment_status = $request->payment_status;
            if ($request->payment_status === 'paid') {
                $booking->paid_amount = $booking->total_price;
            } elseif ($request->payment_status === 'unpaid') {
                $booking->paid_amount = 0;
            }
        }

        $oldStatus = $booking->status;
        $booking->status = $request->status;

        if ($request->status === 'postponed' && $request->filled('postponed_date')) {
            $booking->booking_date = $request->postponed_date;
            if ($request->filled('postponed_slot')) {
                $booking->slot_time = $request->postponed_slot;
            }
        }

        $booking->save();

        // When booking is completed, confirm pending E-Points for referrer as Earning Money
        if ($request->status === 'completed' && $oldStatus !== 'completed') {
            $customer = $booking->customer;
            $completedCount = $customer ? Booking::where('customer_id', $customer->id)->where('status', 'completed')->count() : 0;
            if ($customer && $customer->referred_by && ($customer->first_booking_discount || $completedCount === 1)) {
                $referrer = \App\Models\User::find($customer->referred_by);
                if ($referrer) {
                    $commission = (int) round($booking->total_price * 0.10);
                    $referrer->increment('earning_money', $commission);
                    $referrer->pending_epoints = max(0, $referrer->pending_epoints - $commission);
                    $referrer->save();

                    \App\Models\WalletTransaction::create([
                        'user_id'     => $referrer->id,
                        'type'        => 'credit',
                        'amount'      => $commission,
                        'source'      => 'referral_commission',
                        'status'      => 'confirmed',
                        'description' => "10% referral commission for {$customer->name}'s booking #{$booking->id}",
                    ]);

                    \App\Models\NotificationLog::create([
                        'user_id' => $referrer->id,
                        'type'    => 'referral_reward',
                        'title'   => 'Earning Money Received!',
                        'body'    => "Your referred customer {$customer->name} completed their first booking. You earned ₹{$commission} Earning Money!",
                    ]);
                }

                // Clear the discount flag so it can't be used again
                $customer->update(['first_booking_discount' => false]);
            }

            // Dispatch wash completion emails to Customer, Admin, and Franchisee Admin
            \App\Services\BookingNotificationService::sendBookingCompletedNotifications(
                $booking->fresh(['customer', 'vehicle', 'franchisee.user', 'package', 'washer.user'])
            );
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Order status updated.',
            'booking' => $booking->load(['customer:id,name,phone', 'vehicle']),
        ]);
    }

    public function getExpenses(Request $request)
    {
        $franchisee = $this->getFranchisee($request);

        $expenses = Expense::where('franchisee_id', $franchisee->id)
            ->orderBy('expense_date', 'desc')
            ->get();

        return response()->json($expenses);
    }

    public function addExpense(Request $request)
    {
        $franchisee = $this->getFranchisee($request);

        $request->validate([
            'category'     => 'required|string|in:salary,chemical,maintenance,other',
            'amount'       => 'required|numeric|min:0',
            'description'  => 'nullable|string',
            'expense_date' => 'required|date',
        ]);

        $expense = Expense::create([
            'franchisee_id' => $franchisee->id,
            'category'      => $request->category,
            'amount'        => $request->amount,
            'description'   => $request->description,
            'expense_date'  => $request->expense_date,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Expense recorded.',
            'expense' => $expense,
        ], 201);
    }

    public function deleteExpense(Request $request, $id)
    {
        $franchisee = $this->getFranchisee($request);
        $expense = Expense::where('franchisee_id', $franchisee->id)->findOrFail($id);
        $expense->delete();

        return response()->json(['status' => 'success', 'message' => 'Expense deleted.']);
    }

    public function getReports(Request $request)
    {
        $franchisee = $this->getFranchisee($request);
        $period = $request->input('period', 'monthly'); // daily, weekly, monthly, yearly
        $now = Carbon::now();

        $query = Booking::where('franchisee_id', $franchisee->id)->where('status', 'completed');
        $expQuery = Expense::where('franchisee_id', $franchisee->id);

        if ($request->filled('month') && $request->filled('year')) {
            $query->whereYear('booking_date', $request->year)->whereMonth('booking_date', $request->month);
            $expQuery->whereYear('expense_date', $request->year)->whereMonth('expense_date', $request->month);
        } else {
            switch ($period) {
                case 'daily':
                    $query->whereDate('booking_date', $now->toDateString());
                    $expQuery->whereDate('expense_date', $now->toDateString());
                    break;
                case 'weekly':
                    $query->whereBetween('booking_date', [$now->startOfWeek()->toDateString(), $now->endOfWeek()->toDateString()]);
                    $expQuery->whereBetween('expense_date', [$now->copy()->startOfWeek()->toDateString(), $now->copy()->endOfWeek()->toDateString()]);
                    break;
                case 'yearly':
                    $query->whereYear('booking_date', $now->year);
                    $expQuery->whereYear('expense_date', $now->year);
                    break;
                default: // monthly
                    $query->whereYear('booking_date', $now->year)->whereMonth('booking_date', $now->month);
                    $expQuery->whereYear('expense_date', $now->year)->whereMonth('expense_date', $now->month);
            }
        }

        $revenue       = $query->sum('total_price');
        $ordersCount   = $query->count();
        $totalExpenses = $expQuery->sum('amount');
        $royaltyAmount = $ordersCount * floatval($franchisee->royalty_percentage ?? 0);
        $netProfit     = $revenue - $totalExpenses - $royaltyAmount;

        $expenseBreakdown = Expense::where('franchisee_id', $franchisee->id)
            ->select('category', \DB::raw('sum(amount) as total'))
            ->groupBy('category')
            ->get();

        return response()->json([
            'period'            => $period,
            'revenue'           => $revenue,
            'total_income'      => $revenue,
            'orders_count'      => $ordersCount,
            'total_expenses'    => $totalExpenses,
            'total_expense'     => $totalExpenses,
            'royalty_amount'    => $royaltyAmount,
            'royalty_fee'       => $royaltyAmount,
            'net_profit'        => $netProfit,
            'expense_breakdown' => $expenseBreakdown,
            'bookings'          => (clone $query)->with(['vehicle', 'customer:id,name'])->get(),
            'expenses'          => (clone $expQuery)->get(),
        ]);
    }

    public function getRoyalty(Request $request)
    {
        $franchisee = $this->getFranchisee($request);

        $royalties = RoyaltyPayment::where('franchisee_id', $franchisee->id)
            ->orderBy('due_date', 'desc')
            ->get();

        $upcoming = $royalties->where('status', '!=', 'paid')->first();
        $daysUntilDue = null;
        if ($upcoming) {
            $daysUntilDue = Carbon::now()->diffInDays(Carbon::parse($upcoming->due_date), false);
        }

        return response()->json([
            'royalties'      => $royalties,
            'upcoming'       => $upcoming,
            'days_until_due' => $daysUntilDue,
            'alert'          => $daysUntilDue !== null && $daysUntilDue <= 7,
            'royalty_rate'   => $franchisee->royalty_percentage,
        ]);
    }

    public function getSubscriptions(Request $request)
    {
        $franchisee = $this->getFranchisee($request);

        $subscriptions = Subscription::with(['customer:id,name,phone,address', 'package'])
            ->where('status', 'active')
            ->where(function ($query) use ($franchisee) {
                $query->where('schedules->franchisee_id', $franchisee->id)
                    ->orWhereHas('bookings', function ($q) use ($franchisee) {
                        $q->where('franchisee_id', $franchisee->id);
                    });
            })
            ->orderBy('id', 'desc')
            ->get();

        return response()->json($subscriptions);
    }

    public function rescheduleService(Request $request, $bookingId)
    {
        $franchisee = $this->getFranchisee($request);

        $booking = Booking::with('package')->where('franchisee_id', $franchisee->id)
            ->findOrFail($bookingId);

        if ($booking->status === 'completed' || $booking->status === 'cancelled') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Completed or cancelled wash bookings cannot be edited or rescheduled.',
            ], 422);
        }

        if ($booking->package && (int) $booking->package->max_bookings === 26) {
            return response()->json([
                'status'  => 'error',
                'message' => 'The 26-wash plan bookings cannot be rescheduled.',
            ], 422);
        }

        if (!in_array($booking->status, ['pending', 'assigned', 'postponed'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This booking cannot be rescheduled.',
            ], 422);
        }

        if ($booking->payment_method !== 'manual' && !$booking->isSlotBooked()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unpaid bookings cannot be rescheduled. At least ₹99 advance or full payment is required.',
            ], 422);
        }

        $request->validate([
            'booking_date' => 'required|date|after_or_equal:today',
            'slot_time'    => 'required|string',
        ]);

        if ($booking->package && (int) $booking->package->max_bookings === 4) {
            $conflict = Booking::where('customer_id', $booking->customer_id)
                ->where('package_id', $booking->package_id)
                ->where('id', '!=', $booking->id)
                ->whereNotIn('status', ['cancelled'])
                ->where('booking_date', $request->booking_date)
                ->exists();

            if ($conflict) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Another wash is already booked for this customer on ' . $request->booking_date . '. You cannot reschedule to this date in a 4-wash plan.',
                ], 422);
            }
        }

        $oldDate = $booking->booking_date;
        $oldSlotTime = $booking->slot_time;

        $booking->update([
            'booking_date' => $request->booking_date,
            'slot_time'    => $request->slot_time,
            'status'       => 'postponed',
        ]);

        \App\Http\Controllers\BookingController::syncSlotBookings($booking->franchisee_id, $oldDate, $oldSlotTime);
        \App\Http\Controllers\BookingController::syncSlotBookings($booking->franchisee_id, $booking->booking_date, $booking->slot_time);

        \App\Models\NotificationLog::create([
            'user_id' => $booking->customer_id,
            'type'    => 'service_reminder',
            'title'   => 'Service Rescheduled',
            'body'    => "Your booking has been rescheduled to {$request->booking_date} at {$request->slot_time}.",
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Service rescheduled.',
            'booking' => $booking->fresh(),
        ]);
    }

    public function getOffers(Request $request)
    {
        $coupons = Coupon::where('status', 'active')
            ->where(function($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()->toDateString());
            })
            ->get();

        return response()->json([
            'offers' => $coupons,
        ]);
    }

    public function toggleSlotStatus(Request $request, $id)
    {
        $franchisee = $this->getFranchisee($request);

        $slot = \App\Models\Slot::where('franchisee_id', $franchisee->id)->findOrFail($id);
        $slot->update(['is_active' => !$slot->is_active]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Slot status updated successfully.',
            'slot'    => $slot,
        ]);
    }
}
