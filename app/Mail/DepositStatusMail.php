<?php

namespace App\Mail;

use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DepositStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public DepositRequest $deposit,
        public string $event,
        public ?string $note = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->event) {
            'credited' => 'Deposit Credited: '.$this->deposit->formattedAmount(),
            'declined' => 'Deposit Declined: '.$this->deposit->formattedAmount(),
            default => 'Deposit Received for Verification: '.$this->deposit->formattedAmount(),
        };

        return new Envelope(
            subject: $subject.' — Emerald Mint',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.deposit-status',
        );
    }
}
