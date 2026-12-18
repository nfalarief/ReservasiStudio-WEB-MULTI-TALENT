<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

abstract class Business extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $q) {
            $user = auth()->user();
            if ($user?->operator()) {
                $q->where($q->qualifyColumn($q->getModel() instanceof Tenant ? 'id' : 'tenant_id'), $user->tenant_id);
            } elseif ($q->getModel() instanceof Booking && $user?->role !== 'admin') {
                $q->where('user_id', $user?->id ?? 0);
            }
        });
    }
}
