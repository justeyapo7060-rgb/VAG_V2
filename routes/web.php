<?php

use App\Http\Controllers\ApprenantController;
use App\Http\Controllers\CohorteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InscriptionController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\ParcoursController;
use App\Http\Controllers\VersementController;
use Illuminate\Support\Facades\Route;

// Tableau de bord (page d'accueil) : chiffres clés + répartition des choix de parcours par module
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/tableau-de-bord/export', [DashboardController::class, 'export'])->name('dashboard.export');

// Modules (ex-formations)
Route::prefix('modules')->name('module.')->group(function () {
    Route::get('/', [ModuleController::class, 'index'])->name('index');
    Route::get('/create', [ModuleController::class, 'create'])->name('create');
    Route::post('/', [ModuleController::class, 'store'])->name('store');
    Route::get('/{module}', [ModuleController::class, 'show'])->name('show');
    Route::get('/{module}/edit', [ModuleController::class, 'edit'])->name('edit');
    Route::put('/{module}', [ModuleController::class, 'update'])->name('update');
    Route::delete('/{module}', [ModuleController::class, 'destroy'])->name('destroy');
});

// Parcours : saisis à la main (formulaire avec select du module lié, intitulé, prix, durée en mois)
Route::prefix('parcours')->name('parcours.')->group(function () {
    Route::get('/create', [ParcoursController::class, 'create'])->name('create');
    Route::post('/', [ParcoursController::class, 'store'])->name('store');
    Route::get('/{parcours}/edit', [ParcoursController::class, 'edit'])->name('edit');
    Route::put('/{parcours}', [ParcoursController::class, 'update'])->name('update');
    Route::delete('/{parcours}', [ParcoursController::class, 'destroy'])->name('destroy');
});

// Versements
Route::get('/versements/impayes', [VersementController::class, 'impayes'])->name('versement.impayes');
Route::get('/inscriptions/{inscription}/versements', [VersementController::class, 'index'])->name('versement.index');
Route::get('/versements/{versement}/recu', [VersementController::class, 'recu'])->name('versement.recu');
Route::get('/versements/{versement}/recu/pdf', [VersementController::class, 'recuPdf'])->name('versement.recu.pdf');
Route::post('/inscriptions/{inscription}/versements', [VersementController::class, 'store'])->name('versement.store');

// Apprenants
Route::prefix('apprenants')->name('apprenant.')->group(function () {
    Route::get('/', [ApprenantController::class, 'index'])->name('index');
    Route::get('/create', [ApprenantController::class, 'create'])->name('create');
    Route::post('/', [ApprenantController::class, 'store'])->name('store');
    Route::get('/{apprenant}/edit', [ApprenantController::class, 'edit'])->name('edit');
    Route::put('/archived/{apprenant}', [ApprenantController::class, 'archived'])->name('archived');
    Route::put('/{apprenant}', [ApprenantController::class, 'update'])->name('update');

    // Fichiers privés : lien signé et temporaire uniquement (voir Apprenant::urlFichier).
    Route::get('/{apprenant}/fichiers/{champ}', [ApprenantController::class, 'fichier'])
        ->middleware('signed')->name('fichier');

    // Ajout de parcours (inscription active) ou nouvelle inscription
    Route::get('/{apprenant}/inscription', [InscriptionController::class, 'create'])->name('inscription.create');
    Route::post('/{apprenant}/inscription', [InscriptionController::class, 'store'])->name('inscription.store');
});

// Cohortes : créées en attente (parcours + période), elles démarrent seules (6 inscrits + date de début) ;
// modification (parcours, période) tant qu'elles sont en attente ; bouton « Terminer » pour les clôturer ;
// suppression possible tant qu'elles sont vides.
Route::resource('cohortes', CohorteController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->names('cohorte');
Route::post('/cohortes/{cohorte}/terminer', [CohorteController::class, 'terminer'])->name('cohorte.terminer');
Route::get('/cohortes/{cohorte}/inscriptions/ajouter', [CohorteController::class, 'createLignes'])->name('cohorte.inscription.create');
Route::post('/cohortes/{cohorte}/inscriptions', [CohorteController::class, 'storeLignes'])->name('cohorte.inscription.store');
Route::delete('/cohortes/{cohorte}/inscriptions/{ligne}', [CohorteController::class, 'retirerLigne'])->name('cohorte.inscription.destroy');