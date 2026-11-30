<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Booking;

class SubscriptionSlotReminderFranchiseeMail extends Mailable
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
        return new Envelope(
            subject: "⏰ Center Alert: Subscription Wash #{$this->washNumber} of {$this->totalWashes} Starting in 30 Mins [#CW-{$this->booking->id}]",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.subscriptions.reminder_franchisee',
            with: [
                'booking'        => $this->booking,
                'customer'       => $this->booking->customer,
                'franchisee'     => $this->booking->franchisee,
                'package'        => $this->booking->package,
                'vehicle'        => $this->booking->vehicle,
                'washNumber'     => $this->washNumber,
                'totalWashes'    => $this->totalWashes,
                'previousWashes' => $this->previousWashes,
                'portalUrl'      => rtrim(config('app.url', 'http://carwash.local'), '/') . '/franchisee/orders',
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
