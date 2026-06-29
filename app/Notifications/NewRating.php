<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class NewRating extends Notification
{
    public function __construct(
        public int $shipmentId,
        public string $shipmentTitle,
        public int $stars,
        public string $senderName
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type'           => 'new_rating',
            'message'        => "Έλαβες αξιολόγηση {$this->stars}★ από {$this->senderName} για «{$this->shipmentTitle}».",
            'shipment_id'    => $this->shipmentId,
            'shipment_title' => $this->shipmentTitle,
            'stars'          => $this->stars,
        ];
    }
}
