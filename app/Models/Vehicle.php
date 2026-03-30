<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use HasFactory;

    // Tell Laravel it is safe to save data into these columns
    protected $fillable = [
        'user_id',
        'plate_number',
        'brand',
        'model',
        'type',
        'mileage',
    ];

    // Optional but good: Link the Vehicle back to the User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}