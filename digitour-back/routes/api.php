<?php

use Illuminate\Support\Facades\Route;

Route::prefix(config('api.version'))->group(function () {
    Route::get('/ping', function () {
        return response()->json([
            'success' => true,
            'message' => 'Digitour API working',
            'code' => 200,
            'data' => null,
        ], 200);
    });
});
