<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ClinicAccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Internal notification sent to platform operators when a clinic submits
 * the homepage "Request a Demo" form.
 */
class ClinicAccessRequestReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public string $adminUrl;

    public function __construct(
        public readonly ClinicAccessRequest $accessRequest,
    ) {
        $this->adminUrl = rtrim((string) config('app.url'), '/').'/admin/demo-requests';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "New Demo Request — {$this->accessRequest->clinic_name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.clinic-access-request',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
