<?php

namespace App\DNS;

class DnsService
{
    public function note(): string
    {
        return 'DNS provider is a separate model from the registrar.';
    }
}
