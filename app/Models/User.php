<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'company_name',
        'tax_number',
        'tax_office',
        'company_address',
        'company_city',
        'phone',
        'contact_email',
        'website',
        'business_type',
        'license_number',
        'vehicle_types',
        'vehicle_features',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function shipments()
    {
        return $this->hasMany(Shipment::class, 'sender_id');
    }

    public function offers()
    {
        return $this->hasMany(Offer::class, 'carrier_id');
    }
}