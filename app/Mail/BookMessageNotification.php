<?php

namespace App\Mail;

use App\Models\BookMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class BookMessageNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public BookMessage $bookMessage;

    public function __construct(BookMessage $bookMessage)
    {
        $this->bookMessage = $bookMessage->loadMissing('book');
        $this->onQueue('book-notifications')->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->bookMessage->email)],
            subject: 'رسالة جديدة بخصوص «' . Str::squish($this->bookMessage->book->title) . '»',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.book-message',
            text: 'emails.book-message-text',
        );
    }
}
