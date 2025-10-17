<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\BulkSubmissionController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\AuthController; // Assuming an AuthController will be created

Route::post('/login', [AuthController::class, 'login']);
Route::post('/sanctum/csrf-cookie', function() {
    return response()->json(['message' => 'CSRF cookie set']);
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::apiResource('applications', ApplicationController::class);
    Route::apiResource('partners', PartnerController::class);

    Route::post('/upload-bulk', [BulkSubmissionController::class, 'upload']);
});
