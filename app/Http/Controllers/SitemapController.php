<?php

namespace App\Http\Controllers;

use App\Models\Projet;
use App\Support\Localisation;
use App\Support\PresentateurProjet;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        return response()
            ->view('sitemap', ['groupes' => $this->groupes()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lignes = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /login', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lignes)."\n", 200, ['Content-Type' => 'text/plain']);
    }

    protected function groupes(): array
    {
        $pages = collect(['accueil', 'projets.index', 'avancement', 'holding', 'charte'])->map(fn (string $route) => [
            'urls' => collect(Localisation::locales())
                ->mapWithKeys(fn ($l) => [$l => Localisation::url($route, [], $l)])
                ->all(),
            'modifie' => null,
        ]);

        $projets = Projet::publies()->ordonnes()->get()->toBase()->map(fn (Projet $p) => [
            'urls' => PresentateurProjet::alternates($p),
            'modifie' => $p->updated_at?->toAtomString(),
        ]);

        return $pages->concat($projets)->values()->all();
    }
}
