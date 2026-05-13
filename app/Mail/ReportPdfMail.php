<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReportPdfMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $reportTitle,
        public readonly string $fileName,
        private readonly string $pdfBytes,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EduStock Report: '.$this->reportTitle);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.report-pdf');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdfBytes, $this->fileName)
                ->withMime('application/pdf'),
        ];
    }
}
