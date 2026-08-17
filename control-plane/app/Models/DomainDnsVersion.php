<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainDnsVersion extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'records_json' => 'array',
        ];
    }
}
