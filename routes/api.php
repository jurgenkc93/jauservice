<?php

use App\Http\Controllers\IntegrationReadController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CreativeJobController;

Route::prefix('creative')->middleware('throttle:40,1,creative-api')->controller(CreativeJobController::class)->group(function () {
    Route::post('next','next');
    Route::post('send','send');
    Route::post('claim','claim');
    Route::post('result','result');
});

Route::prefix('v1')->controller(IntegrationReadController::class)->group(function () {
    Route::get('integrations/me', 'me');
    Route::get('brands/{uuid}/context', 'context');
});
