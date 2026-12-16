<?php

use Illuminate\Support\Facades\Route;

// Backend je samo API. Korisnički interfejs je React aplikacija u folderu frontend/.
Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'api' => url('/api'),
    'frontend' => config('store.frontend_url'),
]));
