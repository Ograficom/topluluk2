<?php

namespace App\Mail;

use App\Models\ShopOrder;
use App\Support\ShopOrders;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sipariş alındı e-postası: ürünler, tutar, havale bilgileri ve alıcının onayladığı ön bilgilendirme formu ile mesafeli
 * satış sözleşmesinin kopyası (sözleşmenin kalıcı bir kopyası alıcıya böyle ulaşır). SMTP, Ayarlar > E-posta'dan gelir.
 */
class ShopOrderPlaced extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ShopOrder $order)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Siparişin alındı: '.$this->order->reference);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.shop-order-placed', with: [
            'order' => $this->order->loadMissing('items'),
            'bank' => ShopOrders::bank(),
        ]);
    }
}
