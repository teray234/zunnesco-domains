<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => 'Zunnesco Domains control plane',
    'edition' => 'core',
    'docs' => '/api/v1/domains/search',
]));
