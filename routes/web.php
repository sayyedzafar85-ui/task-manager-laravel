<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'type' => 'REST API',
    'base_url' => url('/api'),
    'health' => url('/up'),
]));
