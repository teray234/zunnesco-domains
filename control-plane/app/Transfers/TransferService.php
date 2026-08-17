<?php

namespace App\Transfers;

class TransferService
{
    public function note(): string
    {
        return 'Do not obstruct legitimate transfers. Transfer-out: reauth, ownership check, unlock, auth code, notify, audit.';
    }
}
