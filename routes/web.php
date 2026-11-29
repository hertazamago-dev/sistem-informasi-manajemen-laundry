<?php

use Illuminate\Support\Facades\Route;

// Rute dipecah per modul (routes/modules/*.php)
Route::redirect('/', '/dashboard');

foreach (glob(__DIR__ . '/modules/*.php') as $berkas) {
    require $berkas;
}
