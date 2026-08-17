<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainTld extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sample_until_sync' => 'boolean',
        ];
    }
}
