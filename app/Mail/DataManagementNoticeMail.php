<?php

namespace App\Mail;

use App\Models\DataManagementRun;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DataManagementNoticeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly DataManagementRun $run) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'CvSU ID Portal: Data Management Action Completed',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.data-management-notice',
            with: [
                'run' => $this->run,
            ],
        );
    }
}
