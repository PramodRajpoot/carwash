<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Franchisee;
use App\Models\ServicePackage;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Washer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
     * List active customers with their vehicles for manual outlet wash creation.
     */
    public function getCustomers()
    {
        $customers = User::where('role', 'customer')
            ->where('status', 'active')
            ->with('vehicles')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'address']);

        return response()->json($customers);
    }

    /**
     * Add a vehicle for a customer if they don't have one yet.
     */
    public function addCustomerVehicle(Request $request, $customerId)
    {
        $customer = User::where('role', 'customer')->findOrFail($customerId);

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

