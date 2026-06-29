<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ShipmentStatusChanged extends Notification
{
    private static array $labels = [
        'in_transit' => 'σε μεταφορά',
        'delivered'  => 'παραδόθηκε',
    ];

    public function __construct(
        public int $shipmentId,
        public string $shipmentTitle,
        public string $newStatus
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $label = self::$labels[$this->newStatus] ?? $this->newStatus;

        return [
            'type'           => 'shipment_status',
            'message'        => "Η αποστολή «{$this->shipmentTitle}» είναι τώρα {$label}.",
            'shipment_id'    => $this->shipmentId,
            'shipment_title' => $this->shipmentTitle,
            'status'         => $this->newStatus,
        ];
    }
}
