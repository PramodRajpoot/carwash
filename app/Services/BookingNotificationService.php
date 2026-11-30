<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use App\Models\NotificationLog;
use App\Mail\BookingCreatedCustomerMail;
use App\Mail\BookingCreatedAdminMail;
use App\Mail\BookingCreatedFranchiseeMail;
use App\Mail\BookingCompletedCustomerMail;
use App\Mail\BookingCompletedAdminMail;
use App\Mail\BookingCompletedFranchiseeMail;
use App\Mail\SubscriptionSlotReminderCustomerMail;
use App\Mail\SubscriptionSlotReminderAdminMail;
use App\Mail\SubscriptionSlotReminderFranchiseeMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class BookingNotificationService
{
    /**
     * Dispatch booking confirmation emails to Customer, Admin, and Franchisee Admin.
     */
    public static function sendBookingCreatedNotifications(Booking $booking): bool
    {
        try {
            if ($booking->booking_email_sent_at) {
                return false;
            }

            // Do not send if payment is pending for online checkout
            $isPaidOrCod = $booking->payment_status === 'paid'
                || (float)$booking->paid_amount >= 99
                || $booking->payment_method === 'cod'
                || $booking->payment_method === 'subscription';

            if (!$isPaidOrCod && in_array($booking->payment_status, ['pending_payment', 'unpaid', 'failed'], true)) {
                return false;
            }

            $booking->loadMissing(['customer', 'vehicle', 'franchisee.user', 'package']);

            $customer = $booking->customer;
            $franchisee = $booking->franchisee;
            $package = $booking->package;

            // 1. Send to Customer
            if ($customer && !empty($customer->email)) {
                try {
                    Mail::to($customer->email)->send(new BookingCreatedCustomerMail($booking));
                } catch (\Throwable $e) {
                    Log::error("Failed to send booking created email to customer {$customer->email}: " . $e->getMessage());
                }

                NotificationLog::create([
                    'user_id' => $customer->id,
                    'type'    => 'booking_confirmed',
                    'title'   => 'Booking Confirmed!',
                    'body'    => "Your car wash booking #CW-{$booking->id} for " . ($package?->name ?? 'Package') . " on " . \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') . " ({$booking->slot_time}) has been confirmed.",
                ]);
            }

            // 2. Send to Admin(s)
            $adminEmails = self::getAdminEmails();
            if (!empty($adminEmails)) {
                try {
                    Mail::to($adminEmails)->send(new BookingCreatedAdminMail($booking));
                } catch (\Throwable $e) {
                    Log::error("Failed to send booking created email to admin: " . $e->getMessage());
                }
            }

            // 3. Send to Franchisee Admin
            $franchiseeEmail = $franchisee?->user?->email;
            if (!empty($franchiseeEmail)) {
                try {
                    Mail::to($franchiseeEmail)->send(new BookingCreatedFranchiseeMail($booking));
                } catch (\Throwable $e) {
                    Log::error("Failed to send booking created email to franchisee {$franchiseeEmail}: " . $e->getMessage());
                }
            }

            $booking->update(['booking_email_sent_at' => now()]);
            return true;
        } catch (\Throwable $e) {
            Log::error("Critical error in sendBookingCreatedNotifications for booking #{$booking->id}: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return false;
        }
    }

    /**
     * Dispatch wash completion emails to Customer, Admin, and Franchisee Admin.
     */
    public static function sendBookingCompletedNotifications(Booking $booking): bool
    {
        try {
            if ($booking->completion_email_sent_at) {
                return false;
            }

            if ($booking->status !== 'completed') {
                return false;
            }

            $booking->loadMissing(['customer', 'vehicle', 'franchisee.user', 'package', 'washer.user']);

            $customer = $booking->customer;
            $franchisee = $booking->franchisee;
            $package = $booking->package;

            // 1. Send to Customer
            if ($customer && !empty($customer->email)) {
                try {
                    Mail::to($customer->email)->send(new BookingCompletedCustomerMail($booking));
                } catch (\Throwable $e) {
                    Log::error("Failed to send booking completed email to customer {$customer->email}: " . $e->getMessage());
                }

                NotificationLog::create([
                    'user_id' => $customer->id,
                    'type'    => 'booking_completed',
                    'title'   => 'Car Wash Completed! ✨🚘',
                    'body'    => "Your car wash #CW-{$booking->id} has been completed with showroom shine. Thank you for choosing Cleanatdoorstep!",
                ]);
            }

            // 2. Send to Admin(s)
            $adminEmails = self::getAdminEmails();
            if (!empty($adminEmails)) {
                try {
                    Mail::to($adminEmails)->send(new BookingCompletedAdminMail($booking));
                } catch (\Throwable $e) {
                    Log::error("Failed to send booking completed email to admin: " . $e->getMessage());
                }
            }

            // 3. Send to Franchisee Admin
            $franchiseeEmail = $franchisee?->user?->email;
            if (!empty($franchiseeEmail)) {
                try {
                    Mail::to($franchiseeEmail)->send(new BookingCompletedFranchiseeMail($booking));
                } catch (\Throwable $e) {
                    Log::error("Failed to send booking completed email to franchisee {$franchiseeEmail}: " . $e->getMessage());
                }
            }

            $booking->update(['completion_email_sent_at' => now()]);
            return true;
        } catch (\Throwable $e) {
            Log::error("Critical error in sendBookingCompletedNotifications for booking #{$booking->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Dispatch 30-minute subscription wash reminder to Customer, Admin, and Franchisee Admin.
     */
    public static function sendSubscriptionSlotReminderNotifications(
        Booking $booking,
        int $washNumber,
        int $totalWashes,
        array $previousWashes = []
    ): bool {
        try {
            if ($booking->slot_reminder_sent_at) {
                return false;
            }

            $booking->loadMissing(['customer', 'vehicle', 'franchisee.user', 'package']);

            $customer = $booking->customer;
            $franchisee = $booking->franchisee;
            $package = $booking->package;

            // 1. Send to Customer
            if ($customer && !empty($customer->email)) {
                try {
                    Mail::to($customer->email)->send(
                        new SubscriptionSlotReminderCustomerMail($booking, $washNumber, $totalWashes, $previousWashes)
                    );
                } catch (\Throwable $e) {
                    Log::error("Failed to send subscription reminder email to customer {$customer->email}: " . $e->getMessage());
                }

                NotificationLog::create([
                    'user_id' => $customer->id,
                    'type'    => 'subscription_wash_reminder',
                    'title'   => "Wash #{$washNumber} in 30 Mins! 🚗⏰",
                    'body'    => "Wash #{$washNumber} of {$totalWashes} in your {$package?->name} plan will start in approximately 30 minutes ({$booking->slot_time}).",
                ]);
            }

            // 2. Send to Admin(s)
            $adminEmails = self::getAdminEmails();
            if (!empty($adminEmails)) {
                try {
                    Mail::to($adminEmails)->send(
                        new SubscriptionSlotReminderAdminMail($booking, $washNumber, $totalWashes, $previousWashes)
                    );
                } catch (\Throwable $e) {
                    Log::error("Failed to send subscription reminder email to admin: " . $e->getMessage());
                }
            }

            // 3. Send to Franchisee Admin
            $franchiseeEmail = $franchisee?->user?->email;
            if (!empty($franchiseeEmail)) {
                try {
                    Mail::to($franchiseeEmail)->send(
                        new SubscriptionSlotReminderFranchiseeMail($booking, $washNumber, $totalWashes, $previousWashes)
                    );
                } catch (\Throwable $e) {
                    Log::error("Failed to send subscription reminder email to franchisee {$franchiseeEmail}: " . $e->getMessage());
                }
            }

            $booking->update(['slot_reminder_sent_at' => now()]);
            return true;
        } catch (\Throwable $e) {
            Log::error("Critical error in sendSubscriptionSlotReminderNotifications for booking #{$booking->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get active admin/super_admin email addresses.
     */
    public static function getAdminEmails(): array
    {
        $admins = User::whereIn('role', ['admin', 'super_admin'])
            ->where('status', 'active')
            ->whereNotNull('email')
            ->pluck('email')
            ->filter(fn($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->toArray();

        if (empty($admins)) {
            $defaultFrom = config('mail.from.address');
            if ($defaultFrom && filter_var($defaultFrom, FILTER_VALIDATE_EMAIL)) {
                return [$defaultFrom];
            }
        }

        return array_values($admins);
    }
}
