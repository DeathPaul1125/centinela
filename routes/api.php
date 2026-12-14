<?php

use App\Http\Controllers\Api\LicenseApiController;
use Illuminate\Support\Facades\Route;

// API que consume Centinela. La URL base de este sitio es su LICENSE_SERVER_URL.
Route::prefix('v1/licenses')->middleware('throttle:licenses')->group(function () {
    Route::post('activate', [LicenseApiController::class, 'activate']);
    Route::post('validate', [LicenseApiController::class, 'validateLicense']);
});
