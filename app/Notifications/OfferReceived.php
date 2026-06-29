<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class OfferReceived extends Notification
{
    public function __construct(
        public int $shipmentId,
        public string $shipmentTitle,
        public string $carrierName,
        public float $price
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type'           => 'offer_received',
            'message'        => "Νέα προσφορά από {$this->carrierName} για «{$this->shipmentTitle}» — {$this->price}€",
            'shipment_id'    => $this->shipmentId,
            'shipment_title' => $this->shipmentTitle,
        ];
    }
}
