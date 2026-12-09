<?php

namespace App\Mail;

use App\ApplicationStatus;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public ApplicationStatus $status,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->status === ApplicationStatus::Approved
            ? 'Account Application Approved — Emerald Mint'
            : 'Update on Your Account Application — Emerald Mint';

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-status',
        );
    }
}
