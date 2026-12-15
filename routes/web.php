<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'service' => config('app.name', 'Nazeel API'),
        'status' => 'ok',
        'version' => 'v1',
        'health' => url('/api/v1/health'),
    ]);
});
