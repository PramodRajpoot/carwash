<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Expense;
use App\Models\Franchisee;
use App\Models\OutletInventory;
use App\Models\OutletStaff;
use App\Models\ServicePackage;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Washer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OutletManagerController extends Controller
{
    /**
     * Determine whether a service package is an active non-addon Outlet service.
     */
    protected function isOutletPackage(?ServicePackage $package): bool
    {
        if (!$package || $package->is_addon || $package->is_subscription) {
            return false;
        }

        $package->loadMissing('category');
        $categoryName = strtolower(trim($package->category->name ?? ''));

        return $categoryName === 'outlet' || str_contains($categoryName, 'outlet');
    }

    /**
     * Scope query to non-addon, non-subscription Outlet service packages.
     */
    protected function scopeOutletPackages($query)
    {
        return $query->where('is_addon', false)
            ->where('is_subscription', false)
            ->whereHas('category', function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%outlet%']);
            });
    }

    /**
     * Scope bookings query to Outlet wash bookings.
     */
    protected function scopeOutletBookings($query)
    {
        return $query->whereHas('package', function ($q) {
            $q->where('is_addon', false)
              ->whereHas('category', function ($cq) {
                  $cq->whereRaw('LOWER(name) LIKE ?', ['%outlet%']);
              });
        });
    }

    /**
     * List only Outlet services.
     */
    public function getServices()
    {
        $services = $this->scopeOutletPackages(ServicePackage::with(['category', 'addons']))
            ->orderBy('id', 'desc')
            ->get();

        return response()->json($services);
    }

    /**
     * List active franchise centers.
     */
    public function getCenters(Request $request)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);

        $centers = $franchiseeId
            ? Franchisee::where('status', 'active')->where('id', $franchiseeId)
                ->orderBy('center_name')->get(['id', 'center_name', 'city', 'address'])
            : collect();

        return response()->json($centers);
    }

    /**
     * List active washers, optionally filtered by center.
     */
    public function getWashers(Request $request)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);

        $query = Washer::where('status', 'active')
            ->where('franchisee_id', $franchiseeId)
            ->whereHas('user', function ($q) {
                $q->where('status', 'active');
            })
            ->with(['user:id,name,phone,email,status', 'franchisee:id,center_name'])
            ->withCount([
                'bookings as active_tasks' => function ($q) {
                    $q->whereIn('status', ['assigned', 'ongoing']);
                },
            ]);

        return response()->json($query->orderBy('id', 'desc')->get());
    }

    /**
     * Determine whether a customer belongs to this outlet (created by it or booked an outlet wash here).
     */
    protected function customerBelongsToOutlet(User $customer, ?int $franchiseeId): bool
    {
        if (!$franchiseeId) {
            return false;
        }

        if ((int) $customer->franchisee_id === $franchiseeId) {
            return true;
        }

        return $this->scopeOutletBookings(Booking::confirmedOrder())
            ->where('franchisee_id', $franchiseeId)
            ->where('customer_id', $customer->id)
            ->exists();
    }

    /**
     * List active customers belonging strictly to this outlet (created here or booked an outlet wash here).
     */
    public function getCustomers(Request $request)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId) {
            return response()->json([]);
        }

        $customers = User::where('role', 'customer')
            ->where('status', 'active')
            ->where(function ($query) use ($franchiseeId) {
                $query->where('franchisee_id', $franchiseeId)
                    ->orWhereHas('bookings', function ($b) use ($franchiseeId) {
                        $this->scopeOutletBookings($b)
                            ->where('franchisee_id', $franchiseeId)
                            ->confirmedOrder();
                    });
            })
            ->with('vehicles')
            ->withCount(['bookings as outlet_bookings_count' => function ($q) use ($franchiseeId) {
                $this->scopeOutletBookings($q)
                    ->where('franchisee_id', $franchiseeId)
                    ->confirmedOrder();
            }])
            ->withSum(['bookings as outlet_total_spent' => function ($q) use ($franchiseeId) {
                $this->scopeOutletBookings($q)
                    ->where('franchisee_id', $franchiseeId)
                    ->whereNotIn('status', ['cancelled']);
            }], 'total_price')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'address', 'franchisee_id', 'status', 'created_at']);

        return response()->json($customers);
    }

    /**
     * Create a walk-in or outlet customer scoped to this outlet (with optional initial vehicle).
     */
    public function createCustomer(Request $request)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        $request->validate([
            'name'         => 'required|string|max:255',
            'phone'        => 'required|string|max:20',
            'email'        => 'required|string|email|max:255|unique:users,email',
            'address'      => 'nullable|string|max:1000',
            'vehicle_type' => 'nullable|string|max:50',
            'make_model'   => 'nullable|string|max:120',
            'plate_number' => 'nullable|string|max:40',
        ]);

        $customer = DB::transaction(function () use ($request, $franchiseeId) {
            $user = User::create([
                'name'          => trim($request->name),
                'email'         => strtolower(trim($request->email)),
                'phone'         => trim($request->phone),
                'address'       => $request->filled('address') ? trim($request->address) : null,
                'password'      => Hash::make(Str::random(12)),
                'role'          => 'customer',
                'franchisee_id' => $franchiseeId,
                'status'        => 'active',
            ]);

            if ($request->filled('make_model')) {
                Vehicle::create([
                    'customer_id'  => $user->id,
                    'vehicle_type' => strtolower(trim($request->input('vehicle_type', 'sedan'))),
                    'make_model'   => trim($request->make_model),
                    'plate_number' => $request->filled('plate_number') ? strtoupper(trim($request->plate_number)) : null,
                ]);
            }

            return $user->load('vehicles');
        });

        return response()->json([
            'status'   => 'success',
            'message'  => 'Customer created successfully.',
            'customer' => $customer,
        ], 201);
    }

    /**
     * View a customer's details, vehicles, and bookings at this outlet.
     */
    public function getCustomerDetails(Request $request, $id)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);
        $customer = User::where('role', 'customer')
            ->with('vehicles')
            ->findOrFail($id, ['id', 'name', 'email', 'phone', 'address', 'franchisee_id', 'status', 'created_at']);

        if (!$this->customerBelongsToOutlet($customer, $franchiseeId)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This customer does not belong to your outlet.',
            ], 403);
        }

        $bookings = $this->scopeOutletBookings(Booking::confirmedOrder())
            ->where('franchisee_id', $franchiseeId)
            ->where('customer_id', $customer->id)
            ->with(['vehicle', 'package', 'washer.user'])
            ->orderBy('booking_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'customer' => $customer,
            'bookings' => $bookings,
        ]);
    }

    /**
     * Update basic contact info for a customer belonging to this outlet.
     */
    public function updateCustomer(Request $request, $id)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        $customer = User::where('role', 'customer')->findOrFail($id);

        if (!$this->customerBelongsToOutlet($customer, $franchiseeId)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This customer does not belong to your outlet.',
            ], 403);
        }

        $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'required|string|max:20',
            'email'   => 'required|string|email|max:255|unique:users,email,' . $customer->id,
            'address' => 'nullable|string|max:1000',
        ]);

        $customer->update([
            'name'    => trim($request->name),
            'phone'   => trim($request->phone),
            'email'   => strtolower(trim($request->email)),
            'address' => $request->filled('address') ? trim($request->address) : null,
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Customer updated successfully.',
            'customer' => $customer->fresh('vehicles'),
        ]);
    }

    /**
     * Add a vehicle for a customer belonging to this outlet.
     */
    public function addCustomerVehicle(Request $request, $customerId)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);
        $customer = User::where('role', 'customer')->findOrFail($customerId);

        if (!$this->customerBelongsToOutlet($customer, $franchiseeId)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This customer does not belong to your outlet.',
            ], 403);
        }

        $request->validate([
            'vehicle_type' => 'required|string|max:50',
            'make_model'   => 'required|string|max:120',
            'plate_number' => 'nullable|string|max:40',
        ]);

        $vehicle = Vehicle::create([
            'customer_id'  => $customer->id,
            'vehicle_type' => strtolower(trim($request->vehicle_type)),
            'make_model'   => trim($request->make_model),
            'plate_number' => $request->filled('plate_number') ? strtoupper(trim($request->plate_number)) : null,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Vehicle added successfully.',
            'vehicle' => $vehicle,
        ], 201);
    }

    /**
     * List Outlet wash bookings only.
     */
    public function getOrders(Request $request)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId) {
            return response()->json([], 200);
        }

        $today = Carbon::today()->toDateString();

        $query = $this->scopeOutletBookings(Booking::confirmedOrder())
            ->where('franchisee_id', $franchiseeId)
            ->with(['customer:id,name,phone,email,address', 'vehicle', 'franchisee', 'package.category', 'washer.user']);

        $orders = $query
            ->orderByRaw("CASE WHEN status IN ('pending', 'assigned', 'ongoing', 'postponed') AND booking_date >= ? THEN 0 ELSE 1 END ASC", [$today])
            ->orderBy('booking_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json($orders);
    }

    /**
     * Create a manual Outlet wash booking. Only Outlet services are permitted.
     */
    public function createOrder(Request $request)
    {
        $request->validate([
            'customer_id'    => 'required|exists:users,id',
            'vehicle_id'     => 'required|exists:vehicles,id',
            'package_id'     => 'required|exists:service_packages,id',
            'franchisee_id'  => 'nullable|exists:franchisees,id',
            'washer_id'      => 'nullable|exists:washers,id',
            'booking_date'   => 'required|date|after_or_equal:today',
            'slot_time'      => 'required|string|max:100',
            'address'        => 'nullable|string|max:1000',
            'total_price'    => 'required|numeric|min:0',
            'gst_amount'     => 'nullable|numeric|min:0',
            'payment_status' => 'required|in:unpaid,paid,partially_paid',
            'paid_amount'    => 'nullable|numeric|min:0',
        ]);

        $customer = User::where('role', 'customer')->find($request->customer_id);
        if (!$customer) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Selected user is not a valid customer.',
            ], 422);
        }

        $vehicle = Vehicle::where('id', $request->vehicle_id)
            ->where('customer_id', $customer->id)
            ->first();

        if (!$vehicle) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Selected vehicle does not belong to the chosen customer.',
            ], 422);
        }

        $package = ServicePackage::with('category')->findOrFail($request->package_id);
        if (!$this->isOutletPackage($package)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Outlet manager can only create bookings for Outlet services.',
            ], 422);
        }

        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No franchise location is assigned to this outlet manager. Contact Super Admin.',
            ], 403);
        }

        if ($request->filled('franchisee_id') && (int) $request->franchisee_id !== $franchiseeId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'The wash location is fixed and cannot be changed.',
            ], 422);
        }

        $washerId = $request->input('washer_id');

        if ($washerId) {
            if (!$franchiseeId) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Please select a center before assigning a washer.',
                ], 422);
            }

            $washerValid = Washer::where('id', $washerId)
                ->where('franchisee_id', $franchiseeId)
                ->where('status', 'active')
                ->whereHas('user', fn ($q) => $q->where('status', 'active'))
                ->exists();

            if (!$washerValid) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Selected washer is not active or does not belong to the selected center.',
                ], 422);
            }
        }

        $totalPrice = (float) $request->total_price;
        $gstAmount = $request->filled('gst_amount')
            ? (float) $request->gst_amount
            : round($totalPrice * 0.18 / 1.18, 2);

        $paidAmount = $request->payment_status === 'paid'
            ? $totalPrice
            : (float) $request->input('paid_amount', $request->payment_status === 'partially_paid' ? min(99, $totalPrice) : 0);

        $bookingAddress = $request->filled('address')
            ? trim($request->input('address'))
            : ($customer->address ?: null);

        $booking = Booking::create([
            'customer_id'    => $customer->id,
            'vehicle_id'     => $vehicle->id,
            'package_id'     => $package->id,
            'franchisee_id'  => $franchiseeId ?: null,
            'washer_id'      => $washerId ?: null,
            'booking_date'   => $request->booking_date,
            'slot_time'      => $request->slot_time,
            'address'        => $bookingAddress,
            'total_price'    => $totalPrice,
            'gst_amount'     => $gstAmount,
            'payment_status' => $request->payment_status,
            'payment_type'   => $request->payment_status === 'partially_paid' ? 'partial' : 'full',
            'advance_amount' => $request->payment_status === 'partially_paid' ? $paidAmount : $totalPrice,
            'paid_amount'    => $paidAmount,
            'status'         => ($franchiseeId || $washerId) ? 'assigned' : 'pending',
            'payment_method' => 'manual',
        ]);

        if ($booking->franchisee_id) {
            BookingController::syncSlotBookings($booking->franchisee_id, $booking->booking_date, $booking->slot_time);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Outlet wash created successfully.',
            'booking' => $booking->load(['customer', 'vehicle', 'franchisee', 'package.category', 'washer.user']),
        ], 201);
    }

    /**
     * Bulk-assign up to 2 outlet washes at a time to a center (and optionally a washer).
     */
    public function assignOrders(Request $request)
    {
        $request->validate([
            'booking_ids'   => 'required|array|min:1|max:2',
            'booking_ids.*' => 'required|integer|distinct|exists:bookings,id',
            'franchisee_id' => 'required|exists:franchisees,id',
            'washer_id'     => 'nullable|exists:washers,id',
        ], [
            'booking_ids.max' => 'You can assign at most 2 washes at a time.',
        ]);

        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No franchise location is assigned to this outlet manager. Contact Super Admin.',
            ], 403);
        }

        $washerId = $request->filled('washer_id') ? (int) $request->washer_id : null;

        if ($washerId) {
            $washerValid = Washer::where('id', $washerId)
                ->where('franchisee_id', $franchiseeId)
                ->where('status', 'active')
                ->whereHas('user', fn ($q) => $q->where('status', 'active'))
                ->exists();

            if (!$washerValid) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Selected washer is not active or does not belong to the chosen center.',
                ], 422);
            }
        }

        $bookings = Booking::with('package.category')
            ->whereIn('id', $request->booking_ids)
            ->get();

        foreach ($bookings as $booking) {
            if (!$this->isOutletPackage($booking->package)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Order #{$booking->id} is not an outlet service wash and cannot be assigned here.",
                ], 422);
            }

            if (in_array($booking->status, ['completed', 'cancelled'], true)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Order #{$booking->id} is {$booking->status} and cannot be assigned.",
                ], 422);
            }

            if ($booking->payment_method !== 'manual' && !$booking->isSlotBooked()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Order #{$booking->id} is unpaid. At least ₹99 advance or full payment is required before assigning.",
                ], 422);
            }
        }

        $updatedBookings = DB::transaction(function () use ($bookings, $franchiseeId, $washerId, $request) {
            $results = [];

            foreach ($bookings as $booking) {
                $oldFranchiseeId = $booking->franchisee_id;

                $booking->franchisee_id = $franchiseeId;
                if ($request->has('washer_id')) {
                    $booking->washer_id = $washerId;
                }
                if ($booking->status === 'pending') {
                    $booking->status = 'assigned';
                }
                $booking->save();

                BookingController::syncSlotBookings($oldFranchiseeId, $booking->booking_date, $booking->slot_time);
                BookingController::syncSlotBookings($booking->franchisee_id, $booking->booking_date, $booking->slot_time);

                $results[] = $booking->fresh(['customer', 'vehicle', 'franchisee', 'package.category', 'washer.user']);
            }

            return $results;
        });

        return response()->json([
            'status'   => 'success',
            'message'  => count($updatedBookings) === 1
                ? 'Outlet wash assigned successfully.'
                : count($updatedBookings) . ' outlet washes assigned successfully.',
            'bookings' => $updatedBookings,
        ]);
    }

    /**
     * Update status/payment of an Outlet wash booking.
     */
    public function updateStatus(Request $request, $id)
    {
        $booking = Booking::with('package.category')->findOrFail($id);

        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId || (int) $booking->franchisee_id !== $franchiseeId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This outlet wash is outside your fixed franchise location.',
            ], 403);
        }

        if (!$this->isOutletPackage($booking->package)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Outlet manager can only manage outlet service washes.',
            ], 422);
        }

        if (in_array($booking->status, ['completed', 'cancelled'], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Completed or cancelled wash bookings cannot be edited.',
            ], 422);
        }

        $request->validate([
            'status'         => 'required|string|in:pending,assigned,ongoing,completed,cancelled,postponed',
            'payment_status' => 'nullable|string|in:unpaid,paid,partially_paid',
            'washer_id'      => 'nullable|exists:washers,id',
        ]);

        if ($request->has('washer_id')) {
            if ($request->filled('washer_id')) {
                if (!$booking->franchisee_id) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Assign a center before assigning a washer.',
                    ], 422);
                }

                $washerValid = Washer::where('id', $request->washer_id)
                    ->where('franchisee_id', $booking->franchisee_id)
                    ->where('status', 'active')
                    ->whereHas('user', fn ($q) => $q->where('status', 'active'))
                    ->exists();

                if (!$washerValid) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Selected washer is not active or does not belong to the assigned center.',
                    ], 422);
                }

                $booking->washer_id = $request->washer_id;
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
        $booking->save();

        if ($booking->status === 'cancelled' && $booking->franchisee_id) {
            BookingController::syncSlotBookings($booking->franchisee_id, $booking->booking_date, $booking->slot_time);
        }

        if ($booking->status === 'completed' && $oldStatus !== 'completed') {
            \App\Services\BookingNotificationService::sendBookingCompletedNotifications(
                $booking->fresh(['customer', 'vehicle', 'franchisee.user', 'package', 'washer.user'])
            );
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Outlet wash updated successfully.',
            'booking' => $booking->fresh(['customer', 'vehicle', 'franchisee', 'package.category', 'washer.user']),
        ]);
    }

    /**
     * Download invoice for an Outlet wash booking.
     */
    public function downloadInvoice(Request $request, $id)
    {
        $booking = Booking::with('package.category')->findOrFail($id);

        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId || (int) $booking->franchisee_id !== $franchiseeId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This invoice is outside your fixed franchise location.',
            ], 403);
        }

        if (!$this->isOutletPackage($booking->package)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Outlet manager can only view invoices for outlet washes.',
            ], 422);
        }

        return app(SuperAdminController::class)->downloadInvoice($id);
    }

    /**
     * Outlet Partners Dashboard overview KPIs & recent activity.
     */
    public function dashboard(Request $request)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId) {
            return response()->json([
                'center'                => null,
                'today_bookings'        => 0,
                'active_bookings'       => 0,
                'completed_bookings'    => 0,
                'total_bookings'        => 0,
                'total_revenue'         => 0,
                'collected_amount'      => 0,
                'pending_dues'          => 0,
                'total_expenses'        => 0,
                'low_stock_count'       => 0,
                'total_inventory_items' => 0,
                'active_staff_count'    => 0,
                'outlet_customers_count'=> 0,
                'recent_bookings'       => [],
            ]);
        }

        $center = Franchisee::find($franchiseeId, ['id', 'center_name', 'city', 'address', 'status']);
        $today = Carbon::today()->toDateString();

        $baseBookings = $this->scopeOutletBookings(Booking::confirmedOrder())
            ->where('franchisee_id', $franchiseeId);

        $todayBookings = (clone $baseBookings)->whereDate('booking_date', $today)->count();
        $activeBookings = (clone $baseBookings)->whereIn('status', ['pending', 'assigned', 'ongoing', 'postponed'])->count();
        $completedBookings = (clone $baseBookings)->where('status', 'completed')->count();
        $totalBookings = (clone $baseBookings)->count();

        $nonCancelled = (clone $baseBookings)->whereNotIn('status', ['cancelled'])->get();
        $totalRevenue = round((float) $nonCancelled->where('status', 'completed')->sum('total_price'), 2);
        $collectedAmount = round((float) $nonCancelled->sum(fn ($b) => $b->advance_paid), 2);
        $pendingDues = round((float) $nonCancelled->sum(fn ($b) => $b->rest_amount), 2);

        $totalExpenses = round((float) Expense::where('franchisee_id', $franchiseeId)->sum('amount'), 2);
        $lowStockCount = OutletInventory::where('franchisee_id', $franchiseeId)
            ->whereColumn('quantity', '<=', 'min_stock_level')
            ->count();
        $totalInventoryItems = OutletInventory::where('franchisee_id', $franchiseeId)->count();

        $staffCount = OutletStaff::where('franchisee_id', $franchiseeId)->where('status', 'active')->count();
        $unlinkedWasherCount = Washer::where('franchisee_id', $franchiseeId)
            ->where('status', 'active')
            ->whereNotIn('id', OutletStaff::where('franchisee_id', $franchiseeId)->whereNotNull('washer_id')->pluck('washer_id'))
            ->count();

        $outletCustomersCount = User::where('role', 'customer')
            ->where('status', 'active')
            ->where(function ($query) use ($franchiseeId) {
                $query->where('franchisee_id', $franchiseeId)
                    ->orWhereHas('bookings', function ($b) use ($franchiseeId) {
                        $this->scopeOutletBookings($b)
                            ->where('franchisee_id', $franchiseeId)
                            ->confirmedOrder();
                    });
            })
            ->count();

        $recentBookings = (clone $baseBookings)
            ->with(['customer:id,name,phone', 'vehicle', 'package', 'washer.user'])
            ->orderBy('booking_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(6)
            ->get();

        return response()->json([
            'center'                 => $center,
            'today_bookings'         => $todayBookings,
            'active_bookings'        => $activeBookings,
            'completed_bookings'     => $completedBookings,
            'total_bookings'         => $totalBookings,
            'total_revenue'          => $totalRevenue,
            'collected_amount'       => $collectedAmount,
            'pending_dues'           => $pendingDues,
            'total_expenses'         => $totalExpenses,
            'low_stock_count'        => $lowStockCount,
            'total_inventory_items'  => $totalInventoryItems,
            'active_staff_count'     => $staffCount + $unlinkedWasherCount,
            'outlet_customers_count' => $outletCustomersCount,
            'recent_bookings'        => $recentBookings,
        ]);
    }

    // ─── Expense Management ──────────────────────────────────────────────

    public function getExpenses(Request $request)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId) {
            return response()->json([]);
        }

        $query = Expense::where('franchisee_id', $franchiseeId);

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('expense_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('expense_date', '<=', $request->end_date);
        }

        return response()->json(
            $query->orderBy('expense_date', 'desc')->orderBy('id', 'desc')->get()
        );
    }

    public function addExpense(Request $request)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        $request->validate([
            'category'     => 'required|string|in:salary,chemical,maintenance,utilities,rent,inventory,other',
            'amount'       => 'required|numeric|min:0.01',
            'description'  => 'nullable|string|max:1000',
            'expense_date' => 'required|date',
        ]);

        $expense = Expense::create([
            'franchisee_id' => $franchiseeId,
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

    public function updateExpense(Request $request, $id)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        $expense = Expense::where('franchisee_id', $franchiseeId)->findOrFail($id);

        $request->validate([
            'category'     => 'required|string|in:salary,chemical,maintenance,utilities,rent,inventory,other',
            'amount'       => 'required|numeric|min:0.01',
            'description'  => 'nullable|string|max:1000',
            'expense_date' => 'required|date',
        ]);

        $expense->update($request->only('category', 'amount', 'description', 'expense_date'));

        return response()->json([
            'status'  => 'success',
            'message' => 'Expense updated.',
            'expense' => $expense->fresh(),
        ]);
    }

    public function deleteExpense(Request $request, $id)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        $expense = Expense::where('franchisee_id', $franchiseeId)->findOrFail($id);
        $expense->delete();

        return response()->json(['status' => 'success', 'message' => 'Expense deleted.']);
    }

    // ─── Inventory Management ────────────────────────────────────────────

    public function getInventory(Request $request)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId) {
            return response()->json([]);
        }

        $query = OutletInventory::where('franchisee_id', $franchiseeId);

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->boolean('low_stock')) {
            $query->whereColumn('quantity', '<=', 'min_stock_level');
        }
        if ($request->filled('search')) {
            $term = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('item_name', 'like', $term)
                  ->orWhere('sku', 'like', $term)
                  ->orWhere('supplier_name', 'like', $term);
            });
        }

        return response()->json($query->orderBy('item_name')->get());
    }

    public function addInventoryItem(Request $request)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        $request->validate([
            'item_name'         => 'required|string|max:255',
            'sku'               => 'nullable|string|max:100',
            'category'          => 'required|string|in:chemicals,consumables,equipment,accessories,other',
            'quantity'          => 'required|numeric|min:0',
            'unit'              => 'required|string|max:30',
            'min_stock_level'   => 'nullable|numeric|min:0',
            'unit_cost'         => 'nullable|numeric|min:0',
            'supplier_name'     => 'nullable|string|max:255',
            'notes'             => 'nullable|string|max:1000',
            'last_restocked_at' => 'nullable|date',
        ]);

        $item = OutletInventory::create([
            'franchisee_id'     => $franchiseeId,
            'item_name'         => trim($request->item_name),
            'sku'               => $request->filled('sku') ? trim($request->sku) : null,
            'category'          => $request->category,
            'quantity'          => $request->quantity,
            'unit'              => trim($request->unit),
            'min_stock_level'   => $request->input('min_stock_level', 5),
            'unit_cost'         => $request->input('unit_cost', 0),
            'supplier_name'     => $request->filled('supplier_name') ? trim($request->supplier_name) : null,
            'notes'             => $request->notes,
            'last_restocked_at' => $request->input('last_restocked_at', Carbon::today()->toDateString()),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Inventory item added.',
            'item'    => $item,
        ], 201);
    }

    public function updateInventoryItem(Request $request, $id)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        $item = OutletInventory::where('franchisee_id', $franchiseeId)->findOrFail($id);

        $request->validate([
            'item_name'         => 'required|string|max:255',
            'sku'               => 'nullable|string|max:100',
            'category'          => 'required|string|in:chemicals,consumables,equipment,accessories,other',
            'quantity'          => 'required|numeric|min:0',
            'unit'              => 'required|string|max:30',
            'min_stock_level'   => 'nullable|numeric|min:0',
            'unit_cost'         => 'nullable|numeric|min:0',
            'supplier_name'     => 'nullable|string|max:255',
            'notes'             => 'nullable|string|max:1000',
            'last_restocked_at' => 'nullable|date',
        ]);

        $item->update([
            'item_name'         => trim($request->item_name),
            'sku'               => $request->filled('sku') ? trim($request->sku) : null,
            'category'          => $request->category,
            'quantity'          => $request->quantity,
            'unit'              => trim($request->unit),
            'min_stock_level'   => $request->input('min_stock_level', 5),
            'unit_cost'         => $request->input('unit_cost', 0),
            'supplier_name'     => $request->filled('supplier_name') ? trim($request->supplier_name) : null,
            'notes'             => $request->notes,
            'last_restocked_at' => $request->input('last_restocked_at', $item->last_restocked_at),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Inventory item updated.',
            'item'    => $item->fresh(),
        ]);
    }

    public function adjustInventoryStock(Request $request, $id)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        $item = OutletInventory::where('franchisee_id', $franchiseeId)->findOrFail($id);

        $request->validate([
            'type'   => 'required|in:in,out',
            'amount' => 'required|numeric|min:0.01',
            'notes'  => 'nullable|string|max:500',
        ]);

        $amount = (float) $request->amount;
        if ($request->type === 'out' && $item->quantity < $amount) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Insufficient stock quantity for consumption.',
            ], 422);
        }

        $item->quantity = $request->type === 'in'
            ? round($item->quantity + $amount, 2)
            : round($item->quantity - $amount, 2);

        if ($request->type === 'in') {
            $item->last_restocked_at = Carbon::today()->toDateString();
        }
        if ($request->filled('notes')) {
            $item->notes = trim($request->notes);
        }
        $item->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Stock adjusted successfully.',
            'item'    => $item->fresh(),
        ]);
    }

    public function deleteInventoryItem(Request $request, $id)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        $item = OutletInventory::where('franchisee_id', $franchiseeId)->findOrFail($id);
        $item->delete();

        return response()->json(['status' => 'success', 'message' => 'Inventory item deleted.']);
    }

    // ─── Staff Management ────────────────────────────────────────────────

    public function getStaff(Request $request)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId) {
            return response()->json([]);
        }

        $staff = OutletStaff::where('franchisee_id', $franchiseeId)
            ->with('washer.user:id,name,email,phone,status')
            ->orderBy('id', 'desc')
            ->get();

        $linkedWasherIds = $staff->pluck('washer_id')->filter()->all();
        $unlinkedWashers = Washer::where('franchisee_id', $franchiseeId)
            ->whereNotIn('id', $linkedWasherIds)
            ->with('user:id,name,email,phone,status')
            ->get()
            ->map(function ($w) {
                return [
                    'id'           => 'washer_' . $w->id,
                    'washer_id'    => $w->id,
                    'franchisee_id'=> $w->franchisee_id,
                    'name'         => $w->user?->name ?? 'Washer #' . $w->id,
                    'phone'        => $w->user?->phone,
                    'email'        => $w->user?->email,
                    'role_title'   => 'washer',
                    'salary'       => 0,
                    'joining_date' => $w->created_at?->toDateString(),
                    'status'       => $w->status,
                    'notes'        => $w->notes,
                    'is_washer_record' => true,
                ];
            });

        return response()->json($staff->concat($unlinkedWashers)->values());
    }

    public function addStaff(Request $request)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        $enableWasher = $request->boolean('enable_washer_account');

        $request->validate([
            'name'                  => 'required|string|max:255',
            'phone'                 => 'nullable|string|max:20',
            'email'                 => $enableWasher ? 'required|string|email|max:255|unique:users,email' : 'nullable|string|email|max:255',
            'role_title'            => 'required|string|in:washer,detailer,supervisor,receptionist,helper,other',
            'salary'                => 'nullable|numeric|min:0',
            'joining_date'          => 'nullable|date',
            'status'                => 'required|in:active,inactive',
            'notes'                 => 'nullable|string|max:1000',
            'enable_washer_account' => 'nullable|boolean',
            'password'              => $enableWasher ? 'required|string|min:6' : 'nullable|string|min:6',
        ]);

        $staff = DB::transaction(function () use ($request, $franchiseeId, $enableWasher) {
            $washerId = null;

            if ($enableWasher) {
                $user = User::create([
                    'name'     => trim($request->name),
                    'email'    => strtolower(trim($request->email)),
                    'phone'    => $request->phone,
                    'password' => Hash::make($request->password),
                    'role'     => 'washer',
                    'status'   => $request->status,
                ]);

                $washer = Washer::create([
                    'user_id'       => $user->id,
                    'franchisee_id' => $franchiseeId,
                    'status'        => $request->status,
                    'notes'         => $request->notes,
                ]);

                $washerId = $washer->id;
            }

            return OutletStaff::create([
                'franchisee_id' => $franchiseeId,
                'washer_id'     => $washerId,
                'name'          => trim($request->name),
                'phone'         => $request->phone,
                'email'         => $request->filled('email') ? strtolower(trim($request->email)) : null,
                'role_title'    => $request->role_title,
                'salary'        => $request->input('salary', 0),
                'joining_date'  => $request->joining_date,
                'status'        => $request->status,
                'notes'         => $request->notes,
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Staff member added.',
            'staff'   => $staff->load('washer.user:id,name,email,phone,status'),
        ], 201);
    }

    public function updateStaff(Request $request, $id)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        // Support updating a legacy unlinked washer entry (prefixed with washer_)
        if (is_string($id) && str_starts_with($id, 'washer_')) {
            $washerId = (int) str_replace('washer_', '', $id);
            $washer = Washer::where('franchisee_id', $franchiseeId)->with('user')->findOrFail($washerId);

            $request->validate([
                'name'         => 'required|string|max:255',
                'phone'        => 'nullable|string|max:20',
                'email'        => 'nullable|string|email|max:255|unique:users,email,' . $washer->user_id,
                'role_title'   => 'required|string|in:washer,detailer,supervisor,receptionist,helper,other',
                'salary'       => 'nullable|numeric|min:0',
                'joining_date' => 'nullable|date',
                'status'       => 'required|in:active,inactive',
                'notes'        => 'nullable|string|max:1000',
            ]);

            if ($washer->user) {
                $washer->user->update([
                    'name'   => trim($request->name),
                    'phone'  => $request->phone,
                    'email'  => $request->filled('email') ? strtolower(trim($request->email)) : $washer->user->email,
                    'status' => $request->status,
                ]);
            }
            $washer->update([
                'status' => $request->status,
                'notes'  => $request->notes,
            ]);

            $staff = OutletStaff::create([
                'franchisee_id' => $franchiseeId,
                'washer_id'     => $washer->id,
                'name'          => trim($request->name),
                'phone'         => $request->phone,
                'email'         => $request->filled('email') ? strtolower(trim($request->email)) : $washer->user?->email,
                'role_title'    => $request->role_title,
                'salary'        => $request->input('salary', 0),
                'joining_date'  => $request->joining_date,
                'status'        => $request->status,
                'notes'         => $request->notes,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Staff member updated.',
                'staff'   => $staff->load('washer.user:id,name,email,phone,status'),
            ]);
        }

        $staff = OutletStaff::where('franchisee_id', $franchiseeId)->with('washer.user')->findOrFail($id);

        $emailRule = 'nullable|string|email|max:255';
        if ($staff->washer?->user_id) {
            $emailRule .= '|unique:users,email,' . $staff->washer->user_id;
        }

        $request->validate([
            'name'         => 'required|string|max:255',
            'phone'        => 'nullable|string|max:20',
            'email'        => $emailRule,
            'role_title'   => 'required|string|in:washer,detailer,supervisor,receptionist,helper,other',
            'salary'       => 'nullable|numeric|min:0',
            'joining_date' => 'nullable|date',
            'status'       => 'required|in:active,inactive',
            'notes'        => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $staff) {
            $staff->update([
                'name'         => trim($request->name),
                'phone'        => $request->phone,
                'email'        => $request->filled('email') ? strtolower(trim($request->email)) : null,
                'role_title'   => $request->role_title,
                'salary'       => $request->input('salary', 0),
                'joining_date' => $request->joining_date,
                'status'       => $request->status,
                'notes'        => $request->notes,
            ]);

            if ($staff->washer) {
                $staff->washer->update([
                    'status' => $request->status,
                    'notes'  => $request->notes,
                ]);
                if ($staff->washer->user) {
                    $staff->washer->user->update([
                        'name'   => trim($request->name),
                        'phone'  => $request->phone,
                        'email'  => $request->filled('email') ? strtolower(trim($request->email)) : $staff->washer->user->email,
                        'status' => $request->status,
                    ]);
                }
            }
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Staff member updated.',
            'staff'   => $staff->fresh('washer.user:id,name,email,phone,status'),
        ]);
    }

    public function deleteStaff(Request $request, $id)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        if (is_string($id) && str_starts_with($id, 'washer_')) {
            $washerId = (int) str_replace('washer_', '', $id);
            $washer = Washer::where('franchisee_id', $franchiseeId)->findOrFail($washerId);
            $washer->update(['status' => 'inactive']);
            if ($washer->user) {
                $washer->user->update(['status' => 'inactive']);
            }
            return response()->json(['status' => 'success', 'message' => 'Washer deactivated for this outlet.']);
        }

        $staff = OutletStaff::where('franchisee_id', $franchiseeId)->with('washer.user')->findOrFail($id);

        DB::transaction(function () use ($staff) {
            if ($staff->washer) {
                $staff->washer->update(['status' => 'inactive']);
                if ($staff->washer->user) {
                    $staff->washer->user->update(['status' => 'inactive']);
                }
            }
            $staff->delete();
        });

        return response()->json(['status' => 'success', 'message' => 'Staff member removed.']);
    }

    // ─── Reports (Custom Filters) ────────────────────────────────────────

    public function getReports(Request $request)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId) {
            return response()->json([
                'total_bookings'     => 0,
                'completed_bookings' => 0,
                'pending_bookings'   => 0,
                'cancelled_bookings' => 0,
                'total_revenue'      => 0,
                'collected_amount'   => 0,
                'pending_dues'       => 0,
                'online_received'    => 0,
                'offline_received'   => 0,
                'total_expenses'     => 0,
                'net_profit'         => 0,
                'service_breakdown'  => [],
                'expense_breakdown'  => [],
                'bookings'           => [],
                'expenses'           => [],
            ]);
        }

        $bookingsQuery = $this->scopeOutletBookings(Booking::confirmedOrder())
            ->where('franchisee_id', $franchiseeId)
            ->with(['customer:id,name,phone', 'vehicle', 'package', 'washer.user']);

        $expensesQuery = Expense::where('franchisee_id', $franchiseeId);

        if ($request->filled('start_date')) {
            $bookingsQuery->whereDate('booking_date', '>=', $request->start_date);
            $expensesQuery->whereDate('expense_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $bookingsQuery->whereDate('booking_date', '<=', $request->end_date);
            $expensesQuery->whereDate('expense_date', '<=', $request->end_date);
        }
        if ($request->filled('status')) {
            $bookingsQuery->where('status', $request->status);
        }
        if ($request->filled('payment_status')) {
            $bookingsQuery->where('payment_status', $request->payment_status);
        }
        if ($request->filled('payment_mode')) {
            if ($request->payment_mode === 'online') {
                $bookingsQuery->whereIn('payment_method', ['online', 'cashfree', 'upi', 'card']);
            } elseif ($request->payment_mode === 'offline') {
                $bookingsQuery->whereIn('payment_method', ['cod', 'manual', 'cash']);
            }
        }
        if ($request->filled('expense_category')) {
            $expensesQuery->where('category', $request->expense_category);
        }

        $bookings = $bookingsQuery->orderBy('booking_date', 'desc')->orderBy('id', 'desc')->get();
        $expenses = $expensesQuery->orderBy('expense_date', 'desc')->orderBy('id', 'desc')->get();

        $nonCancelled = $bookings->where('status', '!=', 'cancelled');
        $completed = $bookings->where('status', 'completed');

        $totalRevenue = round((float) $completed->sum('total_price'), 2);
        $collectedAmount = round((float) $nonCancelled->sum(fn ($b) => $b->advance_paid), 2);
        $pendingDues = round((float) $nonCancelled->sum(fn ($b) => $b->rest_amount), 2);

        $onlineReceived = round((float) $nonCancelled
            ->whereIn('payment_method', ['online', 'cashfree', 'upi', 'card'])
            ->sum(fn ($b) => $b->advance_paid), 2);
        $offlineReceived = round((float) $nonCancelled
            ->whereIn('payment_method', ['cod', 'manual', 'cash'])
            ->sum(fn ($b) => $b->advance_paid), 2);

        $totalExpenses = round((float) $expenses->sum('amount'), 2);
        $netProfit = round($collectedAmount - $totalExpenses, 2);

        $serviceBreakdown = $nonCancelled->groupBy(fn ($b) => $b->package?->name ?? 'Outlet Service')
            ->map(function ($group, $name) {
                return [
                    'service_name' => $name,
                    'count'        => $group->count(),
                    'revenue'      => round((float) $group->sum('total_price'), 2),
                    'collected'    => round((float) $group->sum(fn ($b) => $b->advance_paid), 2),
                ];
            })->values();

        $expenseBreakdown = $expenses->groupBy('category')
            ->map(function ($group, $category) {
                return [
                    'category' => $category,
                    'count'    => $group->count(),
                    'total'    => round((float) $group->sum('amount'), 2),
                ];
            })->values();

        return response()->json([
            'total_bookings'     => $bookings->count(),
            'completed_bookings' => $completed->count(),
            'pending_bookings'   => $bookings->whereIn('status', ['pending', 'assigned', 'ongoing', 'postponed'])->count(),
            'cancelled_bookings' => $bookings->where('status', 'cancelled')->count(),
            'total_revenue'      => $totalRevenue,
            'collected_amount'   => $collectedAmount,
            'pending_dues'       => $pendingDues,
            'online_received'    => $onlineReceived,
            'offline_received'   => $offlineReceived,
            'total_expenses'     => $totalExpenses,
            'net_profit'         => $netProfit,
            'service_breakdown'  => $serviceBreakdown,
            'expense_breakdown'  => $expenseBreakdown,
            'bookings'           => $bookings->values(),
            'expenses'           => $expenses->values(),
        ]);
    }

    // ─── Billing Management ──────────────────────────────────────────────

    public function getBilling(Request $request)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);
        if (!$franchiseeId) {
            return response()->json([
                'summary' => [
                    'total_billed'    => 0,
                    'total_collected' => 0,
                    'total_pending'   => 0,
                    'gst_collected'   => 0,
                    'paid_count'      => 0,
                    'partial_count'   => 0,
                    'unpaid_count'    => 0,
                ],
                'bills' => [],
            ]);
        }

        $query = $this->scopeOutletBookings(Booking::confirmedOrder())
            ->where('franchisee_id', $franchiseeId)
            ->where('status', '!=', 'cancelled')
            ->with(['customer:id,name,phone,email', 'vehicle', 'package']);

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('booking_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('booking_date', '<=', $request->end_date);
        }

        $bills = $query->orderBy('booking_date', 'desc')->orderBy('id', 'desc')->get();

        $summary = [
            'total_billed'    => round((float) $bills->sum('total_price'), 2),
            'total_collected' => round((float) $bills->sum(fn ($b) => $b->advance_paid), 2),
            'total_pending'   => round((float) $bills->sum(fn ($b) => $b->rest_amount), 2),
            'gst_collected'   => round((float) $bills->where('payment_status', 'paid')->sum('gst_amount'), 2),
            'paid_count'      => $bills->where('payment_status', 'paid')->count(),
            'partial_count'   => $bills->where('payment_status', 'partially_paid')->count(),
            'unpaid_count'    => $bills->where('payment_status', 'unpaid')->count(),
        ];

        return response()->json([
            'summary' => $summary,
            'bills'   => $bills,
        ]);
    }

    public function collectBillPayment(Request $request, $id)
    {
        $franchiseeId = $this->requireFixedFranchisee($request);
        if (!is_int($franchiseeId)) {
            return $franchiseeId;
        }

        $booking = Booking::with('package.category')->findOrFail($id);

        if ((int) $booking->franchisee_id !== $franchiseeId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This bill is outside your fixed franchise location.',
            ], 403);
        }

        if (!$this->isOutletPackage($booking->package)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Outlet manager can only collect payments for outlet washes.',
            ], 422);
        }

        if ($booking->status === 'cancelled') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot collect payment for a cancelled booking.',
            ], 422);
        }

        $request->validate([
            'amount'         => 'nullable|numeric|min:0',
            'mark_paid'      => 'nullable|boolean',
            'payment_method' => 'nullable|string|in:manual,cash,upi,card,online',
        ]);

        $totalPrice = (float) $booking->total_price;

        if ($request->boolean('mark_paid')) {
            $newPaidAmount = $totalPrice;
        } else {
            $collect = (float) $request->input('amount', 0);
            $currentPaid = (float) $booking->advance_paid;
            $newPaidAmount = min($totalPrice, round($currentPaid + $collect, 2));
        }

        $newPaymentStatus = $newPaidAmount >= $totalPrice
            ? 'paid'
            : ($newPaidAmount > 0 ? 'partially_paid' : 'unpaid');

        $booking->paid_amount = $newPaidAmount;
        $booking->payment_status = $newPaymentStatus;
        if ($request->filled('payment_method')) {
            $booking->payment_method = $request->payment_method;
        }
        $booking->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Payment recorded successfully.',
            'booking' => $booking->fresh(['customer:id,name,phone,email', 'vehicle', 'package']),
        ]);
    }

    /**
     * Outlet managers are permanently scoped to the center assigned by Super Admin.
     */
    protected function fixedFranchiseeId(Request $request): ?int
    {
        $franchiseeId = $request->user()->franchisee_id;

        return $franchiseeId ? (int) $franchiseeId : null;
    }

    protected function requireFixedFranchisee(Request $request)
    {
        $franchiseeId = $this->fixedFranchiseeId($request);

        if (!$franchiseeId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No franchise location is assigned to this outlet manager. Contact Super Admin.',
            ], 403);
        }

        return $franchiseeId;
    }
}

