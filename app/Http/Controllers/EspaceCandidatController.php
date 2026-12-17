<?php

namespace App\Http\Controllers;

use App\Enums\StatutCandidature;
use App\Http\Controllers\Concerns\ExigeCandidat;
use App\Models\Candidature;
use App\Support\Localisation;
use App\Support\Recrutement\AccesCandidat;
use App\Support\Recrutement\PresentateurCandidature as P;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class EspaceCandidatController extends Controller
{
    use ExigeCandidat;

    public function index(Request $request, Seo $seo): Response
    {
        $seo->titre(trans('recrutement.dossier.titre'))->indexer(false);
        $candidat = AccesCandidat::actuel($request);
        $liens = [
            'offres' => Localisation::url('recrutement.index'),
            'code' => Localisation::url('candidat.code'),
            'connexion' => Localisation::url('candidat.connexion'),
            'lien' => Localisation::url('candidat.lien'),
            'deconnexion' => Localisation::url('candidat.deconnexion'),
            'supprimer' => Localisation::url('candidat.supprimer'),
        ];

        if (! $candidat) {
            return Inertia::render('site/recrutement/Acces', [
                'code_envoye' => $request->session()->get('code_envoye'),
                'lien_envoye' => (bool) $request->session()->get('lien_envoye'),
                'lien_invalide' => (bool) $request->session()->get('lien_invalide'),
                'code_minutes' => (int) config('site.candidat.code_minutes'),
                'liens' => $liens,
                'textes' => trans('recrutement'),
            ]);
        }

        $candidat->load(['candidatures.offre', 'candidatures.messages']);

        return Inertia::render('site/recrutement/Dossier', [
            'candidat' => [
                'nom' => $candidat->nom,
                'email' => $candidat->email,
                'appareils' => $candidat->connexions()->where('expire_le', '>', now())->count(),
            ],
            'candidatures' => $candidat->candidatures->map(fn (Candidature $c) => P::resume($c))->values(),
            'lien_envoye' => (bool) $request->session()->get('lien_envoye'),
            'conservation_mois' => (int) config('site.candidat.conservation_mois'),
            'liens' => $liens,
            'textes' => trans('recrutement'),
        ]);
    }

    public function candidature(Request $request, Seo $seo, int $candidature): Response
    {
        $c = $this->candidatureDe($request, $candidature);
        $c->messages()->where('du_candidat', false)->whereNull('lu_le')->update(['lu_le' => now()]);
        $seo->titre($c->offre->tr('titre', $c->langue))->indexer(false);

        return Inertia::render('site/recrutement/Candidature', [
            'candidature' => [
                ...P::resume($c),
                'peut_ecrire' => $c->peutEcrire(),
                'peut_retirer' => ! $c->estFinale(),
                'cloturee_le' => $c->cloturee_le?->toIso8601String(),
                'suppression_le' => $c->cloturee_le?->copy()->addMonths((int) config('site.candidat.conservation_mois'))->toIso8601String(),
            ],
            'tests' => P::tests($c),
            'messages' => P::messages($c),
            'reponses' => P::reponses($c),
            'liens' => [
                'dossier' => Localisation::url('candidat.dossier'),
                'message' => Localisation::url('candidat.message', ['candidature' => $c->id]),
                'retrait' => Localisation::url('candidat.retrait', ['candidature' => $c->id]),
            ],
            'textes' => trans('recrutement'),
        ]);
    }

    public function message(Request $request, int $candidature): RedirectResponse
    {
        $c = $this->candidatureDe($request, $candidature);
        abort_unless($c->peutEcrire(), 403);

        $v = $request->validate(['contenu' => ['required', 'string', 'max:3000']], [], ['contenu' => trans('recrutement.messages.nom')]);
        $c->messages()->create(['du_candidat' => true, 'contenu' => trim($v['contenu'])]);

        return back();
    }

    public function retirer(Request $request, int $candidature): RedirectResponse
    {
        $c = $this->candidatureDe($request, $candidature);
        abort_if($c->estFinale(), 422);

        $c->update(['statut' => StatutCandidature::Retiree, 'cloturee_le' => now()]);
        Inertia::flash('toast', ['type' => 'success', 'message' => trans('recrutement.candidature.retiree')]);

        return back();
    }

    public function supprimer(Request $request): RedirectResponse
    {
        $candidat = $this->candidat($request);
        AccesCandidat::deconnecter($request, true);

        DB::transaction(function () use ($candidat) {
            $candidat->candidatures()->with('reponse')->get()->each->supprimerAvecDonnees();
            $candidat->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => trans('recrutement.dossier.supprime')]);

        return redirect(Localisation::url('recrutement.index'));
    }
}
