<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailOtpCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $code,
        public readonly string $purposeLabel,
        public readonly string $recipientName,
        public readonly int $ttlMinutes = 10,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "CvSU ID Portal: Your 6-digit verification code ({$this->code})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp-code',
            with: [
                'code' => $this->code,
                'purposeLabel' => $this->purposeLabel,
                'recipientName' => $this->recipientName,
                'ttlMinutes' => $this->ttlMinutes,
            ],
        );
    }
}
