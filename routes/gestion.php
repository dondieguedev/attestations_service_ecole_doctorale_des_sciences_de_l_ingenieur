<?php

use App\Http\Controllers\CompteController;
use App\Http\Controllers\DemandeController;
use App\Http\Controllers\SignataireController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:gerer-comptes'])->group(function () {
    Route::resource('comptes', CompteController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('comptes/{compte}/renvoyer-activation', [CompteController::class, 'resendActivation'])->name('comptes.activation.resend');
});

Route::middleware(['auth', 'can:generer-attestation'])->group(function () {
    Route::get('demandes', [DemandeController::class, 'index'])->name('demandes.index');
    Route::get('demandes/{demande}', [DemandeController::class, 'show'])->name('demandes.show');
    Route::get('demandes/{demande}/piece/{cle}', [DemandeController::class, 'piece'])->name('demandes.piece');
    Route::post('demandes/{demande}/valider', [DemandeController::class, 'valider'])->name('demandes.valider');
    Route::post('demandes/{demande}/rejeter', [DemandeController::class, 'rejeter'])->name('demandes.rejeter');
});

Route::middleware(['auth', 'can:configurer-signataires'])->group(function () {
    $types = 'doctorat|master|mobilite';
    Route::get('signataires/{type?}', [SignataireController::class, 'edit'])->where('type', $types)->name('signataires.edit');
    Route::put('signataires/{type}', [SignataireController::class, 'update'])->where('type', $types)->name('signataires.update');
});

Route::middleware('auth')->controller(App\Http\Controllers\AttestationController::class)->group(function () {
    Route::middleware('can:generer-attestation')->group(function () {
        Route::get('attestations/nouvelle', 'create')->name('attestations.create');
        Route::get('attestations/{attestation}/modifier', 'edit')->name('attestations.edit');
        Route::post('attestations', 'store')->name('attestations.store');
        Route::put('attestations/{attestation}', 'update')->name('attestations.update');
        Route::delete('attestations/{attestation}', 'destroy')->name('attestations.destroy');
    });
    Route::middleware('can:consulter-attestations')->group(function () {
        Route::get('attestations', 'index')->name('attestations.index');
        Route::get('attestations/{attestation}/pdf', 'download')->name('attestations.pdf');
    });
});

Route::controller(App\Http\Controllers\SignatureController::class)->group(function () {
    Route::get('verifier/{code}', 'verifier')->middleware('throttle:30,1')->name('verifier');
    Route::middleware('auth')->group(function () {
        Route::get('signer', 'index')->name('signer.index');
        Route::post('signer/image', 'image')->middleware('throttle:6,1')->name('signer.image');
        Route::get('signer/{signature}/pdf', 'apercu')->name('signer.apercu');
        Route::post('signer/{signature}', 'decider')->middleware('throttle:6,1')->name('signer.decider');
        Route::post('attestations/{attestation}/annuler', 'annuler')->middleware('can:annuler-attestation')->name('attestations.annuler');
    });
});
