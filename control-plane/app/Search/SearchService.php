<?php

namespace App\Search;

use App\Registrars\RegistrarManager;

class SearchService
{
    public function __construct(private RegistrarManager $registrars)
    {
    }

    public function search(mixed $query): array
    {
        return $this->registrars->default()->search($query);
    }
}
