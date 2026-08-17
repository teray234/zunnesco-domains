<?php

namespace App\Registrars;

use Zunnesco\Domains\Registrar\Adapters\CloudflareRegistrarAdapter;
use Zunnesco\Domains\Registrar\Adapters\GenericHttpEppAdapter;
use Zunnesco\Domains\Registrar\Adapters\NamecheapAdapter;
use Zunnesco\Domains\Registrar\Adapters\NameSiloAdapter;
use Zunnesco\Domains\Registrar\Adapters\OpenSrsAdapter;
use Zunnesco\Domains\Registrar\Adapters\SandboxAdapter;
use Zunnesco\Domains\Registrar\RegistrarAdapter;

class RegistrarManager
{
    public function default(): RegistrarAdapter
    {
        $driver = (string) config('domains.default_registrar', 'sandbox');

        return match ($driver) {
            'cloudflare' => new CloudflareRegistrarAdapter,
            'namecheap' => new NamecheapAdapter,
            'namesilo' => new NameSiloAdapter,
            'opensrs' => new OpenSrsAdapter,
            'epp' => new GenericHttpEppAdapter,
            default => new SandboxAdapter,
        };
    }
}
