<?php

namespace App\Mail;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email envoyé à la cliente quand le magasin fait évoluer sa commande.
 */
class OrderStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public OrderStatus $fromStatus,
        public OrderStatus $toStatus,
        public ?string $note = null,
    ) {
    }

    public function envelope(): Envelope
    {
        $store = Store::info();

        return new Envelope(
            from: new Address($store['email'], $store['name']),
            subject: 'Votre commande '.$this->order->reference.' : '.$this->toStatus->label(),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order-status');
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
