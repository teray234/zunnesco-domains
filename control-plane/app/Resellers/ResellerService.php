<?php

namespace App\Resellers;

class ResellerService
{
    public function note(): string
    {
        return 'Negative margin requires an approval flag. Do not auto-sell below cost without it.';
    }
}
