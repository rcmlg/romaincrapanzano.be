<?php

use App\Http\Controllers\SiteController;
use App\Http\Controllers\SitemapController;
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
        });
}

Route::get('dashboard', fn () => to_route('admin.tableau-de-bord'))->name('dashboard');

require __DIR__.'/admin.php';
require __DIR__.'/settings.php';
