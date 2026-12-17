<?php

namespace App\Http\Controllers;

use App\Enums\StatutFormulaire;
use App\Models\Formulaire;
use App\Support\Recrutement\SchemaFormulaire;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FormulairePublicController extends Controller
{
    public function show(Request $request, Seo $seo, string $slug): Response
    {
        $formulaire = $this->trouver($slug);
        $presente = SchemaFormulaire::presenter($formulaire);

        $seo->titre($presente['nom'])->description((string) $presente['description'])->indexer(false);

        return Inertia::render('site/Formulaire', [
            'formulaire' => $presente,
            'blocage' => $formulaire->blocage(),
            'envoye' => $request->session()->get('formulaire_envoye') === $formulaire->id,
            'conservation_mois' => (int) config('site.candidat.conservation_mois'),
            'textes' => trans('recrutement'),
        ]);
    }

    public function envoyer(Request $request, string $slug): RedirectResponse
    {
        $formulaire = $this->trouver($slug);

        if ($formulaire->blocage()) {
            return back()->withErrors(['formulaire' => trans('recrutement.formulaire.'.$formulaire->blocage())]);
        }

        if (filled($request->input('site_web'))) {
            return back()->with('formulaire_envoye', $formulaire->id);
        }

        $v = $request->validate(
            [...SchemaFormulaire::reglesReponses($formulaire), 'consentement' => ['accepted']],
            [],
            [...SchemaFormulaire::nomsReponses($formulaire), 'consentement' => trans('recrutement.consentement.nom')],
        );

        $formulaire->reponses()->create([
            'langue' => app()->getLocale(),
            'donnees' => SchemaFormulaire::nettoyerReponses($formulaire, $v['reponses'] ?? []),
        ]);

        return back()->with('formulaire_envoye', $formulaire->id);
    }

    protected function trouver(string $slug): Formulaire
    {
        return Formulaire::query()
            ->where('slug', $slug)
            ->where('public', true)
            ->whereIn('statut', [StatutFormulaire::Publie, StatutFormulaire::Ferme])
            ->firstOrFail();
    }
}
