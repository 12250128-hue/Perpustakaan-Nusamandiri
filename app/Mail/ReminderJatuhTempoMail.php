<?php

namespace App\Mail;

use App\Models\PinjamDetail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReminderJatuhTempoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PinjamDetail $detail) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pengingat: Batas Waktu Pengembalian Buku — Perpustakaan Setara Nusa',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reminder_jatuh_tempo',
        );
    }
}
