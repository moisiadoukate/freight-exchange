<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    protected $fillable = [
        'shipment_id',
        'carrier_id',
        'price',
        'notes',
        'status',
        'vehicle_type',
        'vehicle_plate',
        'phone',
        'availability',
    ];

    protected $casts = [
        'availability' => 'date',
        'price' => 'decimal:2',
    ];

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    public function carrier()
    {
        return $this->belongsTo(User::class, 'carrier_id');
    }
}
