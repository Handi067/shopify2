<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Include Shopify routes
require __DIR__ . '/shopify.php';
