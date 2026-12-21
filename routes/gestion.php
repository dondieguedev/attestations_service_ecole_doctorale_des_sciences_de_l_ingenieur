<?php

use App\Http\Controllers\CompteController;
use App\Http\Controllers\SignataireController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:gerer-comptes'])->group(function () {
    Route::resource('comptes', CompteController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('comptes/{compte}/renvoyer-activation', [CompteController::class, 'resendActivation'])->name('comptes.activation.resend');
});

Route::middleware(['auth', 'can:configurer-signataires'])->group(function () {
    $types = 'doctorat|master|mobilite';
    Route::get('signataires/{type?}', [SignataireController::class, 'edit'])->where('type', $types)->name('signataires.edit');
    Route::put('signataires/{type}', [SignataireController::class, 'update'])->where('type', $types)->name('signataires.update');
});
