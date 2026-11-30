<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Booking;

class BookingCompletedAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking
    ) {}

    public function envelope(): Envelope
    {
        $centerName = $this->booking->franchisee?->center_name ?? 'Franchise Center';
        return new Envelope(
            subject: "✅ Booking Completed [#CW-{$this->booking->id}] ({$centerName}) — Cleanatdoorstep Admin",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bookings.completed_admin',
            with: [
                'booking'    => $this->booking,
                'customer'   => $this->booking->customer,
                'franchisee' => $this->booking->franchisee,
                'package'    => $this->booking->package,
                'vehicle'    => $this->booking->vehicle,
                'washer'     => $this->booking->washer,
                'portalUrl'  => rtrim(config('app.url', 'http://carwash.local'), '/') . '/admin/orders',
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
