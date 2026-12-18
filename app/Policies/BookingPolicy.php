<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $u, Booking $b): bool
    {
        return $u->role === 'admin' || $this->manage($u, $b) || $this->own($u, $b);
    }

    public function manage(User $u, Booking $b): bool
    {
        return $u->operator() && $u->tenant_id === $b->tenant_id && ($b->status !== 'Diblokir' || $u->role === 'owner');
    }

    public function own(User $u, Booking $b): bool
    {
        return $u->role === 'customer' && $u->id === $b->user_id;
    }
}
