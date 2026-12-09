<?php

namespace App\Mail;

use App\Models\CardApplication;
use App\Models\PreviewCard;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CardApplicationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public CardApplication $application,
        public string $event,
        public ?PreviewCard $card = null,
        public ?string $note = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->event) {
            'approved' => 'Card Issued: '.$this->application->label.' (•••• '.($this->card?->last4 ?? '****').')',
            'declined' => 'Card Application Declined: '.$this->application->label,
            default => 'Card Application Received: '.$this->application->label,
        };

        return new Envelope(
            subject: $subject.' — Emerald Mint',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.card-application',
        );
    }
}
