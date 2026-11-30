<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Booking;

class BookingCreatedAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking
    ) {}

    public function envelope(): Envelope
    {
        $customerName = $this->booking->customer?->name ?? 'Customer';
        return new Envelope(
            subject: "📋 New Booking Received [#CW-{$this->booking->id}] ({$customerName}) — Cleanatdoorstep Admin",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bookings.created_admin',
            with: [
                'booking'    => $this->booking,
                'customer'   => $this->booking->customer,
                'franchisee' => $this->booking->franchisee,
                'package'    => $this->booking->package,
                'vehicle'    => $this->booking->vehicle,
                'portalUrl'  => rtrim(config('app.url', 'http://carwash.local'), '/') . '/admin/orders',
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
