<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;

/**
 * All data of a country, sent just before it's replaced. Don't queue this: the
 * data is only deleted once the email is on its way.
 */
class CountryDataBackupEmail extends Mailable
{
    public function __construct(
        public string $teamName,
        protected string $fileName,
        protected string $json,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(subject: "Backup of the data of {$this->teamName} in Find Missa");
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(markdown: 'emails.country-data-backup');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->json, $this->fileName)->withMime('application/json'),
        ];
    }
}
