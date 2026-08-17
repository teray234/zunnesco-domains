<?php

namespace App\Contacts;

class ContactService
{
    public function roles(): array
    {
        return ['registrant', 'admin', 'tech', 'billing'];
    }
}
