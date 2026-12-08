<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyUserOtp extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'locked_until' => 'datetime', 'consumed_at' => 'datetime'];
    }
}
