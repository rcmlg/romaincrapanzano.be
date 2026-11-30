<?php

namespace App\Http\Controllers;

use App\Enums\Categorie;
use App\Enums\Secteur;
use App\Models\Projet;
use App\Support\Apercu;
use App\Support\DonneesStructurees;
use App\Support\Localisation;
use App\Support\PresentateurProjet as P;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class SiteController extends Controller
{
    public function __construct(protected Seo $seo) {}

    public function accueil(): Response
    {
        $projets = $this->projets()->get();
        $pro = $projets->where('categorie', Categorie::Pro);
        $perso = $projets->where('categorie', Categorie::Perso);
        $une = $projets->firstWhere('mis_en_avant', true) ?? $projets->first();

        $this->seo->titre(trans('site.accueil.titre'));

        return Inertia::render('site/Accueil', [
            'une' => $une ? P::carte($une) : null,
            'bandeau' => P::cartes($projets->take(12)),
            'pro' => P::cartes($pro->take(8)),
            'perso' => P::cartes($perso->take(6)),
            'secteurs' => $this->secteurs($projets),
            'chiffres' => [
                'projets' => $projets->count(),
                'pro' => $pro->count(),
                'perso' => $perso->count(),
                'secteurs' => $projets->pluck('secteur')->unique()->count(),
            ],
        ]);
    }

    public function liste(Request $request): Response
    {
        $max = config('avancement.max');
        $avancement = filter_var($request->query('avancement'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => $max],
        ]);

        $filtres = [
            'categorie' => is_string($c = $request->query('categorie')) ? Categorie::tryFrom($c)?->value : null,
            'secteur' => is_string($s = $request->query('secteur')) ? Secteur::tryFrom($s)?->value : null,
            'avancement' => $avancement === false ? null : $avancement,
        ];

        $resultats = $this->projets()
            ->when($filtres['categorie'], fn (Builder $q, $v) => $q->where('categorie', $v))
            ->when($filtres['secteur'], fn (Builder $q, $v) => $q->where('secteur', $v))
            ->when($filtres['avancement'] !== null, fn (Builder $q) => $q->where('avancement', $filtres['avancement']))
            ->get();

        $this->seo->titre(trans('site.liste.titre'))->description(trans('site.liste.intro'));

        return Inertia::render('site/Projets', [
            'projets' => P::cartes($resultats),
            'filtres' => $filtres,
            'secteurs' => $this->projets()->get()->pluck('secteur.value')->unique()->values(),
        ]);
    }

    public function projet(string $slug): Response|RedirectResponse
    {
        $projet = $this->projets()->parSlug($slug)->first();

        if (! $projet) {
            $ailleurs = collect(Localisation::locales())
                ->map(fn ($l) => $this->projets()->parSlug($slug, $l)->first())
                ->filter()
                ->first() ?? abort(404);

            return redirect(P::url($ailleurs), Apercu::actif() ? 302 : 301);
        }

        $this->seo
            ->titre($projet->nom)
            ->description($projet->accroche)
            ->type('article')
            ->image($projet->urlImagePartage('og'))
            ->alternates(P::alternates($projet))
            ->jsonLd(DonneesStructurees::projet($projet));

        return Inertia::render('site/Projet', [
            'projet' => P::complet($projet),
            'autres' => P::cartes(
                $this->projets()
                    ->whereKeyNot($projet->id)
                    ->where('categorie', $projet->categorie)
                    ->take(3)
                    ->get()
            ),
        ]);
    }

    public function avancement(): Response
    {
        $projets = $this->projets()->get();

        $this->seo->titre(trans('site.avancement.titre'))->description(trans('site.avancement.intro'));

        return Inertia::render('site/Avancement', [
            'exemples' => collect(range(0, config('avancement.max')))
                ->map(fn ($n) => P::cartes($projets->where('avancement', $n))),
        ]);
    }

    public function holding(): Response
    {
        $this->seo->titre(trans('site.holding.titre'))->description(trans('site.holding.accroche'));

        return Inertia::render('site/Holding');
    }

    public function charte(): Response
    {
        $this->seo->titre(trans('charte.titre'))->description(trans('charte.intro'));

        $dossier = config('charte.dossier');

        return Inertia::render('site/Charte', [
            'textes' => trans('charte'),
            'logos' => collect(config('charte.logos'))->map(fn (array $logo) => [
                'cle' => $logo['cle'],
                'groupe' => $logo['groupe'],
                'fond' => $logo['fond'],
                'apercu' => "brand/{$logo['fichier']}.svg",
                'svg' => "{$dossier}/{$logo['fichier']}.svg",
                'png' => "{$dossier}/{$logo['fichier']}.png",
            ]),
            'couleurs' => config('charte.couleurs'),
            'archive' => $dossier.'/'.config('charte.archive'),
        ]);
    }

    protected function projets(): Builder
    {
        return Projet::query()
            ->unless(Apercu::actif(), fn (Builder $q) => $q->publies())
            ->with('photos')
            ->ordonnes();
    }

    protected function secteurs(Collection $projets): Collection
    {
        return $projets
            ->groupBy(fn (Projet $p) => $p->secteur->value)
            ->map(fn (Collection $groupe, string $secteur) => [
                'cle' => $secteur,
                'nombre' => $groupe->count(),
                'noms' => $groupe->pluck('nom')->all(),
                'url' => Localisation::url('projets.index', ['secteur' => $secteur]),
            ])
            ->sortByDesc('nombre')
            ->values();
    }
}
