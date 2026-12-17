<?php

use App\Http\Controllers\AccesCandidatController;
use App\Http\Controllers\EspaceCandidatController;
use App\Http\Controllers\FormulairePublicController;
use App\Http\Controllers\RecrutementController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TestCandidatController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(config('app.locale').'.accueil'))->name('home');

Route::get('sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

foreach (config('site.locales') as $locale => $_) {
    $segment = fn (string $cle) => config("site.segments.{$cle}.{$locale}");

    Route::prefix($locale)
        ->name("{$locale}.")
        ->middleware(SetLocale::class.':'.$locale)
        ->group(function () use ($segment) {
            Route::get('/', [SiteController::class, 'accueil'])->name('accueil');
            Route::get($segment('projets'), [SiteController::class, 'liste'])->name('projets.index');
            Route::get($segment('projets').'/{slug}', [SiteController::class, 'projet'])->name('projets.show');
            Route::get($segment('avancement'), [SiteController::class, 'avancement'])->name('avancement');
            Route::get($segment('holding'), [SiteController::class, 'holding'])->name('holding');
            Route::get($segment('charte'), [SiteController::class, 'charte'])->name('charte');

            Route::get($segment('formulaires').'/{slug}', [FormulairePublicController::class, 'show'])->name('formulaires.show');
            Route::post($segment('formulaires').'/{slug}', [FormulairePublicController::class, 'envoyer'])->middleware('throttle:10,1,formulaire')->name('formulaires.envoyer');

            Route::get($segment('rejoindre'), [RecrutementController::class, 'index'])->name('recrutement.index');
            Route::get($segment('rejoindre').'/{slug}', [RecrutementController::class, 'offre'])->name('recrutement.offre');
            Route::post($segment('rejoindre').'/{slug}', [RecrutementController::class, 'postuler'])->middleware('throttle:6,1,postuler')->name('recrutement.postuler');

            $dossier = $segment('dossier');
            Route::get($dossier, [EspaceCandidatController::class, 'index'])->name('candidat.dossier');
            Route::post("{$dossier}/code", [AccesCandidatController::class, 'code'])->middleware('throttle:5,10,code-candidat')->name('candidat.code');
            Route::post("{$dossier}/connexion", [AccesCandidatController::class, 'connexion'])->middleware('throttle:10,10,connexion-candidat')->name('candidat.connexion');
            Route::post("{$dossier}/lien", [AccesCandidatController::class, 'lien'])->middleware('throttle:3,10,lien-candidat')->name('candidat.lien');
            Route::get("{$dossier}/lien/{jeton}", [AccesCandidatController::class, 'ouvrir'])->middleware('throttle:20,10,ouvrir-lien')->name('candidat.ouvrir');
            Route::post("{$dossier}/deconnexion", [AccesCandidatController::class, 'deconnexion'])->name('candidat.deconnexion');
            Route::delete($dossier, [EspaceCandidatController::class, 'supprimer'])->name('candidat.supprimer');
            Route::get("{$dossier}/{candidature}", [EspaceCandidatController::class, 'candidature'])->whereNumber('candidature')->name('candidat.candidature');
            Route::post("{$dossier}/{candidature}/messages", [EspaceCandidatController::class, 'message'])->whereNumber('candidature')->middleware('throttle:10,1,message-candidat')->name('candidat.message');
            Route::post("{$dossier}/{candidature}/retrait", [EspaceCandidatController::class, 'retirer'])->whereNumber('candidature')->name('candidat.retrait');
            Route::get("{$dossier}/{candidature}/tests/{test}", [TestCandidatController::class, 'intro'])->whereNumber(['candidature', 'test'])->name('candidat.test');
            Route::post("{$dossier}/{candidature}/tests/{test}", [TestCandidatController::class, 'commencer'])->whereNumber(['candidature', 'test'])->name('candidat.test.commencer');
            Route::get("{$dossier}/tentatives/{tentative}", [TestCandidatController::class, 'passer'])->whereNumber('tentative')->name('candidat.tentative');
            Route::post("{$dossier}/tentatives/{tentative}/reponse", [TestCandidatController::class, 'repondre'])->whereNumber('tentative')->middleware('throttle:240,1,reponse-test')->name('candidat.tentative.reponse');
            Route::post("{$dossier}/tentatives/{tentative}/rendre", [TestCandidatController::class, 'rendre'])->whereNumber('tentative')->name('candidat.tentative.rendre');
        });
}

Route::get('dashboard', fn () => to_route('admin.tableau-de-bord'))->name('dashboard');

require __DIR__.'/admin.php';
require __DIR__.'/settings.php';
