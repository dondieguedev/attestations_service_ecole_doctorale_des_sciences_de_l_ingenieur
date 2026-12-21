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

Route::middleware('auth')->controller(App\Http\Controllers\AttestationController::class)->group(function () {
    Route::middleware('can:generer-attestation')->group(function () {
        Route::get('attestations/nouvelle', 'create')->name('attestations.create');
        Route::post('attestations', 'store')->name('attestations.store');
    });
    Route::middleware('can:consulter-attestations')->group(function () {
        Route::get('attestations', 'index')->name('attestations.index');
        Route::get('attestations/{attestation}/pdf', 'download')->name('attestations.pdf');
    });
});
