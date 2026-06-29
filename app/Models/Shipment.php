<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $fillable = [
        'sender_id',
        'title',
        'description',
        'origin_city',
        'destination_city',
        'weight_kg',
        'volume_m3',
        'pickup_date',
        'status',
        'pallets',
        'length_m',
        'width_m',
        'height_m',
        'special_truck',
        'truck_type',
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function offers()
    {
        return $this->hasMany(Offer::class);
    }
}