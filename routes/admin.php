<?php

use App\Http\Controllers\Admin\ApercuController;
use App\Http\Controllers\Admin\BanqueQuestionsController;
use App\Http\Controllers\Admin\CandidatureController;
use App\Http\Controllers\Admin\FormulaireController;
use App\Http\Controllers\Admin\OffreController;
use App\Http\Controllers\Admin\PhotoController;
use App\Http\Controllers\Admin\ProjetController;
use App\Http\Controllers\Admin\ReponseFormulaireController;
use App\Http\Controllers\Admin\ReponseTypeController;
use App\Http\Controllers\Admin\TableauDeBordController;
use App\Http\Controllers\Admin\TestController;
use App\Http\Controllers\Admin\TraductionController;
use App\Http\Controllers\Admin\UtilisateurController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:acces-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', TableauDeBordController::class)->name('tableau-de-bord');

        Route::delete('apercu', [ApercuController::class, 'destroy'])->name('apercu.destroy');
        Route::post('apercu/{projet?}', [ApercuController::class, 'store'])->name('apercu.store');

        Route::resource('projets', ProjetController::class)->except('show')->parameters(['projets' => 'projet']);
        Route::post('projets/{projet}/publier', [ProjetController::class, 'publier'])->name('projets.publier');
        Route::post('projets/{projet}/depublier', [ProjetController::class, 'depublier'])->name('projets.depublier');
        Route::post('projets/{projet}/images', [ProjetController::class, 'images'])->name('projets.images');

        Route::post('projets/{projet}/photos', [PhotoController::class, 'store'])->name('photos.store');
        Route::post('projets/{projet}/photos/ordre', [PhotoController::class, 'ordonner'])->name('photos.ordonner');
        Route::patch('projets/{projet}/photos/{photo}', [PhotoController::class, 'update'])->name('photos.update');
        Route::delete('projets/{projet}/photos/{photo}', [PhotoController::class, 'destroy'])->name('photos.destroy');

        Route::post('traduire', TraductionController::class)->middleware('throttle:20,1')->name('traduire');

        Route::middleware('can:formulaires.gerer')->group(function () {
            Route::resource('formulaires', FormulaireController::class)->except('show')->parameters(['formulaires' => 'formulaire']);
            Route::post('formulaires/{formulaire}/dupliquer', [FormulaireController::class, 'dupliquer'])->name('formulaires.dupliquer');
        });

        Route::middleware('can:formulaires.reponses')->group(function () {
            Route::get('formulaires/{formulaire}/reponses', [ReponseFormulaireController::class, 'index'])->name('formulaires.reponses.index');
            Route::get('formulaires/{formulaire}/reponses/export', [ReponseFormulaireController::class, 'export'])->name('formulaires.reponses.export');
            Route::get('formulaires/{formulaire}/reponses/{reponse}', [ReponseFormulaireController::class, 'show'])->scopeBindings()->name('formulaires.reponses.show');
            Route::put('formulaires/{formulaire}/reponses/{reponse}', [ReponseFormulaireController::class, 'update'])->scopeBindings()->name('formulaires.reponses.update');
            Route::delete('formulaires/{formulaire}/reponses/{reponse}', [ReponseFormulaireController::class, 'destroy'])->scopeBindings()->name('formulaires.reponses.destroy');
        });

        Route::prefix('recrutement')->name('recrutement.')->group(function () {
            Route::middleware('can:recrutement.voir')->group(function () {
                Route::get('candidatures', [CandidatureController::class, 'index'])->name('candidatures.index');
                Route::get('candidatures/{candidature}', [CandidatureController::class, 'show'])->name('candidatures.show');
            });

            Route::middleware('can:candidatures.examiner')->group(function () {
                Route::put('candidatures/{candidature}', [CandidatureController::class, 'update'])->name('candidatures.update');
                Route::post('candidatures/{candidature}/messages', [CandidatureController::class, 'message'])->name('candidatures.message');
                Route::post('candidatures/{candidature}/verrou', [CandidatureController::class, 'verrou'])->name('candidatures.verrou');
                Route::post('candidatures/{candidature}/score', [CandidatureController::class, 'score'])->name('candidatures.score');
            });

            Route::middleware('can:recrutement.gerer')->group(function () {
                Route::delete('candidatures/{candidature}', [CandidatureController::class, 'destroy'])->name('candidatures.destroy');
                Route::resource('offres', OffreController::class)->except('show')->parameters(['offres' => 'offre']);
                Route::resource('tests', TestController::class)->except('show')->parameters(['tests' => 'test']);
                Route::resource('banques', BanqueQuestionsController::class)->except(['index', 'show'])->parameters(['banques' => 'banque']);
                Route::post('banques/{banque}/image', [BanqueQuestionsController::class, 'image'])->name('banques.image');
                Route::get('reponses-types', [ReponseTypeController::class, 'index'])->name('reponses-types.index');
                Route::post('reponses-types', [ReponseTypeController::class, 'store'])->name('reponses-types.store');
                Route::put('reponses-types/{reponseType}', [ReponseTypeController::class, 'update'])->name('reponses-types.update');
                Route::delete('reponses-types/{reponseType}', [ReponseTypeController::class, 'destroy'])->name('reponses-types.destroy');
            });
        });

        Route::middleware('can:utilisateurs.gerer')->group(function () {
            Route::get('utilisateurs', [UtilisateurController::class, 'index'])->name('utilisateurs.index');
            Route::post('utilisateurs', [UtilisateurController::class, 'store'])->name('utilisateurs.store');
            Route::put('utilisateurs/{user}', [UtilisateurController::class, 'update'])->name('utilisateurs.update');
            Route::delete('utilisateurs/{user}', [UtilisateurController::class, 'destroy'])->name('utilisateurs.destroy');
        });
    });
