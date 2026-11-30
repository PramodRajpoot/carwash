<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Washer;
use App\Models\User;

class WasherWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public $washer;
    public ?User $user;

    /**
     * Create a new message instance.
     *
     * @param Washer|User $washerOrUser
     */
    public function __construct($washerOrUser)
    {
        if ($washerOrUser instanceof Washer) {
            $this->washer = $washerOrUser->loadMissing(['user', 'franchisee']);
            $this->user = $this->washer->user;
        } elseif ($washerOrUser instanceof User) {
            $this->user = $washerOrUser;
            $this->washer = Washer::where('user_id', $washerOrUser->id)->with('franchisee')->first();
        } else {
            $this->washer = null;
            $this->user = null;
        }
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to Team Cleanatdoorstep! 🚗🧼',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $franchisee = $this->washer?->franchisee;
        $location = $franchisee 
            ? ($franchisee->center_name . ($franchisee->city ? ', ' . $franchisee->city : '')) 
            : 'Central Hub / All Centers';

        $washerIdFormatted = $this->washer 
            ? ('WSH-' . str_pad($this->washer->id, 4, '0', STR_PAD_LEFT)) 
            : ('WSH-' . str_pad($this->user?->id ?? 1, 4, '0', STR_PAD_LEFT));

        return new Content(
            view: 'emails.washer-welcome',
            with: [
                'washer'           => $this->washer,
                'user'             => $this->user,
                'washerName'       => $this->user?->name ?? 'Team Member',
                'washerId'         => $washerIdFormatted,
                'washerPhone'      => $this->user?->phone ?? 'N/A',
                'washerEmail'      => $this->user?->email,
                'assignedLocation' => $location,
                'accountStatus'    => $this->washer?->status ?? $this->user?->status ?? 'active',
                'dashboardUrl'     => rtrim(config('app.url'), '/') . '/washer/dashboard',
                'appUrl'           => config('app.url'),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}
