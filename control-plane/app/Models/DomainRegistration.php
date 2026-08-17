<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainRegistration extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'result_json' => 'array',
        ];
    }
}
