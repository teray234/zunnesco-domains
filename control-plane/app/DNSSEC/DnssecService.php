<?php

namespace App\DNSSEC;

use Zunnesco\Domains\DnsProvider\ZoneEditor;

class DnssecService
{
    public function warning(): string
    {
        return ZoneEditor::dnssec_warning();
    }
}
