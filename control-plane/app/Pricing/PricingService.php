<?php

namespace App\Pricing;

use Zunnesco\Domains\Pricing\PriceSnapshot;

class PricingService
{
    public function snapshot(array $create, array $renew, array $extra = []): array
    {
        return PriceSnapshot::make($create, $renew, $extra);
    }
}
