<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rating extends Model
{
    protected $fillable = [
        'shipment_id',
        'carrier_id',
        'sender_id',
        'stars',
        'comment',
    ];

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    public function carrier()
    {
        return $this->belongsTo(User::class, 'carrier_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
