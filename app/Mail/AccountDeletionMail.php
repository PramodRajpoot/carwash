<?php

namespace App\Mail;

use App\Models\AccountDeletionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountDeletionMail extends Mailable
{
    use Queueable, SerializesModels;

    public AccountDeletionRequest $deletionRequest;
    public string $eventType; // submitted | completed | rejected

    public function __construct(AccountDeletionRequest $deletionRequest, string $eventType = 'submitted')
    {
        $this->deletionRequest = $deletionRequest;
        $this->eventType = $eventType;
    }

    public function envelope(): Envelope
    {
        $subjectMap = [
            'submitted' => 'Account Deletion Request Received (' . $this->deletionRequest->reference_code . ') - Cleanatdoorstep',
            'completed' => 'Account Deletion Completed (' . $this->deletionRequest->reference_code . ') - Cleanatdoorstep',
            'rejected'  => 'Update on Account Deletion Request (' . $this->deletionRequest->reference_code . ') - Cleanatdoorstep',
        ];

        return new Envelope(
            subject: $subjectMap[$this->eventType] ?? $subjectMap['submitted'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-deletion',
            with: [
                'deletionRequest' => $this->deletionRequest,
                'eventType'       => $this->eventType,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
