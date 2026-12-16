<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\BaaExecution;
use App\Models\Tenant;
use App\Services\BaaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Confirmation email sent after a clinic Owner digitally executes the HIPAA BAA,
 * attaching the countersigned PDF agreement when available on private storage.
 */
class BaaExecutedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public string $settingsUrl;

    public function __construct(
        public readonly BaaExecution $execution,
        public readonly Tenant $tenant,
    ) {
        $appUrl = rtrim((string) config('app.url'), '/');
        $parsed = parse_url($appUrl);
        $host = $parsed['host'] ?? 'aesthetic-ai.test';
        $scheme = $parsed['scheme'] ?? 'https';
        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';

        $this->settingsUrl = "{$scheme}://{$tenant->slug}.{$host}{$port}/clinic/settings";
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Executed HIPAA BAA — {$this->execution->legal_entity_name} (v{$this->execution->baa_version})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.baa-executed',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $path = $this->execution->document_path;
        $disk = app(BaaService::class)->resolveDiskForPath($path);

        if ($path === null || $disk === null) {
            return [];
        }

        return [
            Attachment::fromStorageDisk($disk, $path)
                ->as('baa-'.$this->tenant->slug.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
