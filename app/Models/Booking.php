<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'vehicle_id',
        'franchisee_id',
        'washer_id',
        'package_id',
        'booking_date',
        'slot_time',
        'address',
        'status',
        'payment_status',
        'payment_method',
        'total_price',
        'gst_amount',
        'addon_services',
        'addon_price',
        'cashfree_order_id',
        'cashfree_payment_session_id',
        'cashfree_payment_id',
        'epoints_used',
        'earning_money_used',
        'payment_type',
        'advance_amount',
        'paid_amount',
        'coupon_code',
        'coupon_discount',
        'service_photos',
        'service_video',
        'washer_review',
        'has_water_electricity',
        'subscription_id',
        'booking_email_sent_at',
        'completion_email_sent_at',
        'slot_reminder_sent_at',
    ];

    protected $casts = [
        'addon_services' => 'array',
        'service_photos' => 'array',
        'has_water_electricity' => 'boolean',
        'gst_amount' => 'decimal:2',
        'earning_money_used' => 'decimal:2',
        'advance_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'coupon_discount' => 'decimal:2',
        'booking_email_sent_at' => 'datetime',
        'completion_email_sent_at' => 'datetime',
        'slot_reminder_sent_at' => 'datetime',
    ];

    protected $appends = [
        'advance_paid',
        'rest_amount',
    ];

    protected function resolveEffectiveTotal(): float
    {
        $total = (float) ($this->total_price ?? 0);
        if ($total <= 0 && $this->relationLoaded('package') && $this->package && (float) ($this->package->price ?? 0) > 0) {
            $isSub = $this->payment_method === 'subscription'
                || $this->package->is_subscription
                || in_array((int) $this->package->max_bookings, [4, 26], true);
            if ($isSub) {
                $base = (float) $this->package->price;
                $total = (float) round($base + round($base * 0.18));
            }
        }
        return $total;
    }

    public function getAdvancePaidAttribute(): float
    {
        $total = $this->resolveEffectiveTotal();

        if ($this->payment_status === 'paid') {
            $paid = (float) ($this->paid_amount ?? 0);
            return round($paid > 0 ? $paid : $total, 2);
        }

        return round(max(0, (float) ($this->paid_amount ?? 0)), 2);
    }

    public function getRestAmountAttribute(): float
    {
        if (in_array($this->payment_status, ['paid', 'refunded'], true) || $this->payment_method === 'subscription') {
            return 0.00;
        }

        $total = $this->resolveEffectiveTotal();
        return round(max(0, $total - $this->advance_paid), 2);
    }

    public function getServicePhotosAttribute($value)
    {
        if (is_null($value)) {
            return [];
        }
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode($value, true);
        if (is_string($decoded)) {
            $decoded = json_decode($decoded, true);
        }
        return is_array($decoded) ? $decoded : [];
    }

    public function getAddonServicesAttribute($value)
    {
        if (is_null($value)) {
            return [];
        }
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode($value, true);
        if (is_string($decoded)) {
            $decoded = json_decode($decoded, true);
        }
        return is_array($decoded) ? $decoded : [];
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function franchisee()
    {
        return $this->belongsTo(Franchisee::class);
    }

    public function washer()
    {
        return $this->belongsTo(Washer::class);
    }

    public function package()
    {
        return $this->belongsTo(ServicePackage::class, 'package_id');
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    /**
     * Scope for bookings that represent confirmed orders (paid in full, at least ₹99 advance,
     * refunded after payment, or manually created by Super Admin).
     * Unpaid / pending_payment / failed customer bookings with paid_amount < 99 are excluded.
     */
    public function scopeConfirmedOrder($query)
    {
        return $query->where(function ($q) {
            $q->where('payment_status', 'paid')
              ->orWhere('payment_status', 'refunded')
              ->orWhere('paid_amount', '>=', 99)
              ->orWhere(function ($sub) {
                  $sub->where('payment_status', 'partially_paid')
                      ->where('paid_amount', '>=', 99);
              })
              ->orWhere('payment_method', 'manual');
        });
    }

    /**
     * Scope for bookings that have actually booked/reserved a slot.
     * Slot is ONLY booked in two cases:
     * 1. User has paid full payment (payment_status == 'paid')
     * 2. User has paid at least ₹99 (paid_amount >= 99, or payment_status == 'partially_paid' with paid_amount >= 99)
     * If payment is failed, unpaid, pending_payment, or paid_amount < 99, slot is NOT booked.
     */
    public function scopeSlotBooked($query)
    {
        return $query->whereNotIn('status', ['cancelled'])
            ->where(function ($q) {
                $q->where('payment_status', 'paid')
                  ->orWhere('paid_amount', '>=', 99)
                  ->orWhere(function ($sub) {
                      $sub->where('payment_status', 'partially_paid')
                          ->where('paid_amount', '>=', 99);
                  });
            });
    }

    /**
     * Check if this individual booking has booked a slot.
     */
    public function isSlotBooked(): bool
    {
        if ($this->status === 'cancelled') {
            return false;
        }

        if ($this->payment_status === 'paid') {
            return true;
        }

        $paid = (float) ($this->paid_amount ?? 0);
        return $paid >= 99;
    }
}
