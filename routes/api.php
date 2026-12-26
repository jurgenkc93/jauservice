<?php

use App\Http\Controllers\IntegrationReadController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->controller(IntegrationReadController::class)->group(function () {
    Route::get('integrations/me', 'me');
    Route::get('brands/{uuid}/context', 'context');
});
