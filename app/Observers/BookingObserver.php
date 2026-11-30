<?php

namespace App\Observers;

use App\Models\Booking;
use App\Services\BookingNotificationService;

class BookingObserver
{
    /**
     * Handle the Booking "created" event.
     */
    public function created(Booking $booking): void
    {
        // For COD, Subscription, or immediate full payment, send booking emails
        if ($booking->payment_method === 'cod'
            || $booking->payment_method === 'subscription'
            || $booking->payment_status === 'paid'
            || (float)$booking->paid_amount >= 99
        ) {
            BookingNotificationService::sendBookingCreatedNotifications($booking);
        }
    }

    /**
     * Handle the Booking "updated" event.
     */
    public function updated(Booking $booking): void
    {
        // 1. If payment just completed (e.g. via Cashfree) and booking email hasn't been sent yet
        if ($booking->wasChanged('payment_status') || $booking->wasChanged('paid_amount')) {
            if (($booking->payment_status === 'paid' || (float)$booking->paid_amount >= 99) && !$booking->booking_email_sent_at) {
                BookingNotificationService::sendBookingCreatedNotifications($booking);
            }
        }

        // 2. If status was changed to completed and completion email hasn't been sent yet
        if ($booking->wasChanged('status') && $booking->status === 'completed' && !$booking->completion_email_sent_at) {
            BookingNotificationService::sendBookingCompletedNotifications($booking);
        }
    }
}
