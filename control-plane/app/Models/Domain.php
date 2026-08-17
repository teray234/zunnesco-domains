<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Domain extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'locked' => 'boolean',
            'auto_renew' => 'boolean',
            'sandbox' => 'boolean',
            'price_snapshot' => 'array',
            'ssl_dns_challenge' => 'array',
            'expires_at' => 'datetime',
            'created_at_evidence' => 'datetime',
            'expires_at_evidence' => 'datetime',
            'grace_until' => 'datetime',
            'redemption_until' => 'datetime',
        ];
    }
}
