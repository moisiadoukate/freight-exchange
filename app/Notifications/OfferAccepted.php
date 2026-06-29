<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class OfferAccepted extends Notification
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
            'type'           => 'offer_accepted',
            'message'        => "Η προσφορά σου έγινε αποδεκτή για «{$this->shipmentTitle}»!",
            'shipment_id'    => $this->shipmentId,
            'shipment_title' => $this->shipmentTitle,
        ];
    }
}
