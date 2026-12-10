<?php

use App\Http\Controllers\ResidenceController;
use Illuminate\Support\Facades\Route;

Route::get('residences', [ResidenceController::class, 'index'])->name('api.residences.index');

Route::get('residences/{residence}', [ResidenceController::class, 'show'])
    ->whereNumber('residence')
    ->name('api.residences.show')
    ->missing(static fn () => response()->json(['message' => 'Résidence introuvable.'], 404));
