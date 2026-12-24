<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'alternate_phone',
        'address',
        'role',
        'franchisee_id',
        'outlet_owner_name',
        'outlet_location',
        'outlet_address',
        'outlet_manager_contact',
        'agreement_date',
        'launch_date',
        'outlet_status',
        'referral_code',
        'referred_by',
        'referral_coins',
        'reward_coins',
        'e_points',
        'pending_epoints',
        'first_booking_discount',
        'status',
        'avatar',
        'google_id',
        'earning_money',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at'       => 'datetime',
        'password'                => 'hashed',
        'agreement_date'          => 'date:Y-m-d',
        'launch_date'             => 'date:Y-m-d',
        'referral_coins'          => 'integer',
        'reward_coins'            => 'integer',
        'e_points'                => 'integer',
        'pending_epoints'         => 'integer',
        'first_booking_discount'  => 'boolean',
        'earning_money'           => 'decimal:2',
    ];

    protected $appends = ['avatar_url'];

    public function getAvatarUrlAttribute()
    {
        if (!$this->avatar) {
            return null;
        }
        if (str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://')) {
            return $this->avatar;
        }
        if (request()) {
            return request()->root() . '/' . ltrim($this->avatar, '/');
        }
        return url($this->avatar);
    }

    // ─── Relations ─────────────────────────────────────────────

    public function franchisee()
    {
        return $this->hasOne(Franchisee::class);
    }

    public function assignedFranchisee()
    {
        return $this->belongsTo(Franchisee::class, 'franchisee_id');
    }

    public function washer()
    {
        return $this->hasOne(Washer::class);
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'customer_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'customer_id');
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class, 'customer_id');
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referrals()
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class, 'customer_id');
    }

    public function feedbackReviews()
    {
        return $this->hasMany(FeedbackReview::class, 'customer_id');
    }

    public function notifications()
    {
        return $this->hasMany(NotificationLog::class);
    }

    public function blogPosts()
    {
        return $this->hasMany(BlogPost::class, 'author_id');
    }

    public function bankDetail()
    {
        return $this->hasOne(UserBankDetail::class);
    }

    public function withdrawalRequests()
    {
        return $this->hasMany(WithdrawalRequest::class);
    }

    public function deletionRequests()
    {
        return $this->hasMany(AccountDeletionRequest::class);
    }
}
