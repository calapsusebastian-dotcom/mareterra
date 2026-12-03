<?php

use App\Http\Controllers\ApiController;
use App\Http\Middleware\ApiToken;
use Illuminate\Support\Facades\Route;

Route::middleware([ApiToken::class, 'throttle:60,1'])->group(function () {
    Route::get('lotes', [ApiController::class, 'lots']);
    Route::get('lotes/{code}', [ApiController::class, 'lot']);
    Route::post('acatar/cataciones', [ApiController::class, 'cupping']);
});
