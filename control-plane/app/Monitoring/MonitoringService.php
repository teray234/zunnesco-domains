<?php

namespace App\Monitoring;

class MonitoringService
{
    public function rdapStub(string $fqdn): array
    {
        return [
            'ok' => false,
            'code' => 'RDAP_STUB',
            'fqdn' => $fqdn,
            'note' => 'Prefer RDAP over WHOIS. Monitoring is stubbed in Core. Do not scrape illegally. Next module: Zunnesco Monitor.',
        ];
    }
}
