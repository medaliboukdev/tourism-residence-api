<?php

use App\Http\Controllers\HebergementController;
use App\Http\Controllers\ResidenceController;
use App\Http\Middleware\AutoriserEcrituresCatalogueLocal;
use Illuminate\Support\Facades\Route;

Route::get('residences', [ResidenceController::class, 'index'])
    ->middleware('throttle:catalogue')
    ->name('api.residences.index');

Route::get('residences/{residence}', [ResidenceController::class, 'show'])
    ->whereNumber('residence')
    ->middleware('throttle:catalogue')
    ->name('api.residences.show')
    ->missing(static fn () => response()->json(['message' => 'Résidence introuvable.'], 404));

Route::middleware(AutoriserEcrituresCatalogueLocal::class)->group(function (): void {
    Route::post('residences', [ResidenceController::class, 'store'])->name('api.residences.store');
    Route::patch('residences/{residence}', [ResidenceController::class, 'update'])
        ->whereNumber('residence')
        ->name('api.residences.update');

    Route::post('residences/{residence}/hebergements', [HebergementController::class, 'store'])
        ->whereNumber('residence')
        ->name('api.residences.hebergements.store');
    Route::patch('residences/{residence}/hebergements/{hebergement}', [HebergementController::class, 'update'])
        ->whereNumber(['residence', 'hebergement'])
        ->scopeBindings()
        ->name('api.residences.hebergements.update');

    Route::delete('residences/{residence}', [ResidenceController::class, 'destroy'])
        ->whereNumber('residence')
        ->name('api.residences.destroy')
        ->missing(static fn () => response()->json(['message' => 'Résidence introuvable.'], 404));

    Route::delete('residences/{residence}/hebergements/{hebergement}', [HebergementController::class, 'destroy'])
        ->whereNumber(['residence', 'hebergement'])
        ->scopeBindings()
        ->name('api.residences.hebergements.destroy');
    Route::delete('residences/{residence}/hebergements/{hebergement}/photos/{photo}', [HebergementController::class, 'destroyPhoto'])
        ->whereNumber(['residence', 'hebergement', 'photo'])
        ->scopeBindings()
        ->name('api.residences.hebergements.photos.destroy');
});
