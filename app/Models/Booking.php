<?php

namespace App\Models;

class Booking extends Business
{
    public function room()
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOccupied($q, $room, $day)
    {
        return $q->withoutGlobalScope('tenant')->where('tenant_id', $room->tenant_id)->where('room_id', $room->id)->where('day', $day)->where('status', '!=', 'Batal');
    }
}
