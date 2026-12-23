<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Alerte interne envoyée au magasin à chaque nouvelle commande.
 */
class NewOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        $store = Store::info();

        return new Envelope(
            from: new Address($store['email'], $store['name']),
            subject: 'Nouvelle commande '.$this->order->reference,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.new-order');
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
