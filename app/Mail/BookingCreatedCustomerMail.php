<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Booking;

class BookingCreatedCustomerMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "🚗 Your Booking is Confirmed! [#CW-{$this->booking->id}] — Cleanatdoorstep",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bookings.created_customer',
            with: [
                'booking'    => $this->booking,
                'customer'   => $this->booking->customer,
                'franchisee' => $this->booking->franchisee,
                'package'    => $this->booking->package,
                'vehicle'    => $this->booking->vehicle,
                'portalUrl'  => rtrim(config('app.url', 'http://carwash.local'), '/') . '/customer/bookings',
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
