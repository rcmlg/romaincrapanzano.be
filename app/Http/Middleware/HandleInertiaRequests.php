<?php

namespace App\Http\Middleware;

use App\Models\Offre;
use App\Support\Apercu;
use App\Support\Localisation;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'permissions' => fn () => $request->user()?->getAllPermissions()->pluck('name')->values() ?? [],
                'role' => fn () => $request->user()?->getRoleNames()->first(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',

            'racine' => rtrim(asset('/'), '/'),
            'locale' => fn () => app()->getLocale(),
            'locales' => fn () => collect(config('site.locales'))
                ->map(fn ($l, $code) => ['code' => $code, 'nom' => $l['nom'], 'intl' => $l['intl']])
                ->values(),
            'alternates' => fn () => app(Seo::class)->urlsParLangue($request),
            'seo' => fn () => app(Seo::class)->versTableau($request),
            't' => fn () => trans('site'),
            'avancement' => fn () => $this->avancement(),
            'apercu' => fn () => Apercu::actif($request),
            'liens' => fn () => [
                'accueil' => Localisation::url('accueil'),
                'projets' => Localisation::url('projets.index'),
                'pro' => Localisation::url('projets.index', ['categorie' => 'pro']),
                'perso' => Localisation::url('projets.index', ['categorie' => 'perso']),
                'avancement' => Localisation::url('avancement'),
                'holding' => Localisation::url('holding'),
                'charte' => Localisation::url('charte'),
                'rejoindre' => Localisation::url('recrutement.index'),
                'dossier' => Localisation::url('candidat.dossier'),
            ],
            'offres_ouvertes' => fn () => Offre::query()->acceptantCandidatures()->count(),
            'contacts' => fn () => (object) array_filter(config('site.contacts')),
        ];
    }

    protected function avancement(): array
    {
        return [
            'max' => config('avancement.max'),
            'niveaux' => collect(config('avancement.niveaux'))
                ->map(fn ($n, $niveau) => [
                    'niveau' => $niveau,
                    'libelle' => Localisation::traduire($n['libelle']),
                    'description' => Localisation::traduire($n['description']),
                ])
                ->values(),
        ];
    }
}
