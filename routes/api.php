<?php

use App\Http\Controllers\ResidenceController;
use Illuminate\Support\Facades\Route;

Route::get('residences', [ResidenceController::class, 'index'])->name('api.residences.index');
