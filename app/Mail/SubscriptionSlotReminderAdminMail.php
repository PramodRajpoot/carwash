<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Booking;

class SubscriptionSlotReminderAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public int $washNumber,
        public int $totalWashes,
        public array $previousWashes = []
    ) {}

    public function envelope(): Envelope
    {
        $customerName = $this->booking->customer?->name ?? 'Customer';
        return new Envelope(
            subject: "⏰ Subscription Alert: Wash #{$this->washNumber} of {$this->totalWashes} Starting in 30 Mins ({$customerName}) — Admin",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.subscriptions.reminder_admin',
            with: [
                'booking'        => $this->booking,
                'customer'       => $this->booking->customer,
                'franchisee'     => $this->booking->franchisee,
                'package'        => $this->booking->package,
                'vehicle'        => $this->booking->vehicle,
                'washNumber'     => $this->washNumber,
                'totalWashes'    => $this->totalWashes,
                'previousWashes' => $this->previousWashes,
                'portalUrl'      => rtrim(config('app.url', 'http://carwash.local'), '/') . '/admin/orders',
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
