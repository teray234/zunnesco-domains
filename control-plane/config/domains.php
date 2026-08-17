<?php

return [
    'api_key' => env('ZNDO_API_KEY', ''),
    'hmac_skew' => (int) env('ZNDO_HMAC_SKEW', 300),
    'default_registrar' => env('ZNDO_DEFAULT_REGISTRAR', 'sandbox'),
];
