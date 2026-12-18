<?php

namespace App\Models;

class Facility extends Business
{
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
