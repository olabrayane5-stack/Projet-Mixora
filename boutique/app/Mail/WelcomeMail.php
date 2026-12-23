<?php

namespace App\Mail;

use App\Models\User;
use App\Support\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email de bienvenue envoyé à la création d'un compte cliente.
 */
class WelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user)
    {
    }

    public function envelope(): Envelope
    {
        $store = Store::info();

        return new Envelope(
            from: new Address($store['email'], $store['name']),
            subject: 'Bienvenue chez '.$store['name'].' !',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.welcome');
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
