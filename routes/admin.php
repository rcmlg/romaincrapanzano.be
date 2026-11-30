<?php

use App\Http\Controllers\Admin\ApercuController;
use App\Http\Controllers\Admin\PhotoController;
use App\Http\Controllers\Admin\ProjetController;
use App\Http\Controllers\Admin\TableauDeBordController;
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

        Route::middleware('can:utilisateurs.gerer')->group(function () {
            Route::get('utilisateurs', [UtilisateurController::class, 'index'])->name('utilisateurs.index');
            Route::post('utilisateurs', [UtilisateurController::class, 'store'])->name('utilisateurs.store');
            Route::put('utilisateurs/{user}', [UtilisateurController::class, 'update'])->name('utilisateurs.update');
            Route::delete('utilisateurs/{user}', [UtilisateurController::class, 'destroy'])->name('utilisateurs.destroy');
        });
    });
