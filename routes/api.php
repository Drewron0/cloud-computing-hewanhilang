<?php

use App\Http\Controllers\SupabaseAnimalController;
use Illuminate\Support\Facades\Route;

Route::prefix('animals')->group(function (): void {
    Route::get('/', [SupabaseAnimalController::class, 'index']);
    Route::post('/', [SupabaseAnimalController::class, 'store']);

    Route::whereNumber('id')->group(function (): void {
        Route::get('/{id}', [SupabaseAnimalController::class, 'show']);
        Route::put('/{id}', [SupabaseAnimalController::class, 'update']);
        Route::delete('/{id}', [SupabaseAnimalController::class, 'destroy']);
        Route::get('/{id}/sightings', [SupabaseAnimalController::class, 'sightings']);
        Route::post('/{id}/sightings', [SupabaseAnimalController::class, 'storeSighting']);
    });
});
