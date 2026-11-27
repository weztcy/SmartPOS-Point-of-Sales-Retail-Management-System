<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['app' => 'SmartPOS API', 'health' => '/api/health', 'frontend' => config('app.frontend_url', 'http://127.0.0.1:5173')]);
});
