<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Business
{
    use SoftDeletes;

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
