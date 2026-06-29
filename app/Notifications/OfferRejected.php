<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class OfferRejected extends Notification
{
    public function __construct(
        public int $shipmentId,
        public string $shipmentTitle
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type'           => 'offer_rejected',
            'message'        => "Η προσφορά σου απορρίφθηκε για «{$this->shipmentTitle}».",
            'shipment_id'    => $this->shipmentId,
            'shipment_title' => $this->shipmentTitle,
        ];
    }
}
