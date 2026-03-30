<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'service_type',
        'service_date',
        'mileage_at_service',
        'cost',
        'notes',
        'status',
        'next_due_date',
        'next_due_mileage',
    ];

    // Link record back to its vehicle
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }
}
