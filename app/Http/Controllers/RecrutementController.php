<?php

namespace App\Http\Controllers;

use App\Enums\TypeOffre;
use App\Models\Candidat;
use App\Models\Candidature;
use App\Models\Offre;
use App\Support\HeureLocale;
use App\Support\Localisation;
use App\Support\Recrutement\AccesCandidat;
use App\Support\Recrutement\PresentateurOffre;
use App\Support\Recrutement\SchemaFormulaire;
use App\Support\Recrutement\Score;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class RecrutementController extends Controller
{
    public function index(Request $request, Seo $seo): Response
    {
        $type = $request->enum('type', TypeOffre::class);

        $offres = Offre::query()
            ->visibles()
            ->with(['projet', 'tests'])
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderByRaw('ferme_le is null')
            ->orderBy('ferme_le')
            ->latest()
            ->get();

        $seo->titre(trans('recrutement.liste.titre'))->description(trans('recrutement.liste.intro'));

        return Inertia::render('site/recrutement/Offres', [
            'offres' => $offres->map(fn (Offre $o) => PresentateurOffre::carte($o))->values(),
            'types' => Offre::query()->visibles()->distinct()->pluck('type')->map(fn ($t) => $t->value)->values(),
            'filtres' => ['type' => $type?->value],
            'dossier' => Localisation::url('candidat.dossier'),
            'connecte' => AccesCandidat::actuel($request) !== null,
            'textes' => trans('recrutement'),
        ]);
    }

    public function offre(Request $request, Seo $seo, string $slug): Response
    {
        $offre = $this->trouver($slug);
        $offre->load(['projet', 'tests', 'formulaire']);
        $candidat = AccesCandidat::actuel($request);
        $langue = $offre->langueAffichee();
        $presente = PresentateurOffre::complet($offre);

        $seo->titre($presente['titre'])
            ->description($presente['resume'])
            ->alternates(collect(Localisation::locales())->mapWithKeys(fn ($l) => [$l => Localisation::url('recrutement.offre', ['slug' => $offre->slug], $l)])->all());

        if ($offre->blocage() === null) {
            $seo->jsonLd(PresentateurOffre::donneesStructurees($offre));
        }

        $existante = $candidat ? $offre->candidatures()->where('candidat_id', $candidat->id)->first() : null;

        return Inertia::render('site/recrutement/Offre', [
            'offre' => $presente,
            'formulaire' => $offre->formulaire ? SchemaFormulaire::presenter($offre->formulaire, $langue) : null,
            'candidat' => $candidat ? ['nom' => $candidat->nom, 'email' => $candidat->email] : null,
            'candidature' => $existante ? Localisation::url('candidat.candidature', ['candidature' => $existante->id]) : null,
            'conservation_mois' => (int) config('site.candidat.conservation_mois'),
            'code_minutes' => (int) config('site.candidat.code_minutes'),
            'acces' => [
                'email_connu' => (bool) $request->session()->get('email_connu'),
                'code_envoye' => $request->session()->get('code_envoye'),
            ],
            'liens' => [
                'liste' => Localisation::url('recrutement.index'),
                'dossier' => Localisation::url('candidat.dossier'),
                'code' => Localisation::url('candidat.code'),
                'connexion' => Localisation::url('candidat.connexion'),
            ],
            'textes' => trans('recrutement'),
        ]);
    }

    public function postuler(Request $request, string $slug): RedirectResponse
    {
        $offre = $this->trouver($slug);
        $offre->load('formulaire');

        if ($blocage = $offre->blocage()) {
            return back()->withErrors(['offre' => trans("recrutement.offre.blocage.{$blocage}", ['date' => HeureLocale::locale($offre->ouvre_le)?->locale(app()->getLocale())->isoFormat('LLL')])]);
        }

        $candidat = AccesCandidat::actuel($request);
        $langue = $offre->langueAffichee();
        $formulaire = $offre->formulaire;

        $v = $request->validate(
            [
                'nom' => [$candidat ? 'nullable' : 'required', 'string', 'max:120'],
                'email' => [$candidat ? 'nullable' : 'required', 'email', 'max:255'],
                'consentement' => ['accepted'],
                ...($formulaire ? SchemaFormulaire::reglesReponses($formulaire) : []),
            ],
            [],
            [
                'nom' => trans('recrutement.postuler.nom'),
                'email' => trans('recrutement.postuler.email'),
                'consentement' => trans('recrutement.consentement.nom'),
                ...($formulaire ? SchemaFormulaire::nomsReponses($formulaire, $langue) : []),
            ],
        );

        if (filled($request->input('site_web'))) {
            return back();
        }

        if (! $candidat && Candidat::where('email', Candidat::normaliserEmail($v['email']))->exists()) {
            return back()->withErrors(['email' => trans('recrutement.postuler.email_connu')])->with('email_connu', true);
        }

        if ($candidat && $offre->candidatures()->where('candidat_id', $candidat->id)->exists()) {
            return back()->withErrors(['offre' => trans('recrutement.postuler.deja')]);
        }

        $nouveau = $candidat === null;

        $candidature = DB::transaction(function () use ($candidat, $v, $offre, $formulaire, $langue, &$nouveau) {
            $candidat ??= Candidat::create([
                'email' => Candidat::normaliserEmail($v['email']),
                'nom' => trim($v['nom']),
                'langue' => app()->getLocale(),
            ]);

            $reponse = $formulaire?->reponses()->create([
                'langue' => $langue,
                'donnees' => SchemaFormulaire::nettoyerReponses($formulaire, $v['reponses'] ?? []),
            ]);

            return Candidature::create([
                'offre_id' => $offre->id,
                'candidat_id' => $candidat->id,
                'reponse_id' => $reponse?->id,
                'langue' => $langue,
                'consentement_le' => now(),
            ]);
        });

        Score::recalculer($candidature);
        $candidat = $candidature->candidat;

        if ($nouveau) {
            AccesCandidat::connecter($request, $candidat);
        }

        try {
            AccesCandidat::envoyerLien($candidat, confirmation: true);
        } catch (Throwable $e) {
            report($e);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => trans('recrutement.postuler.envoyee')]);

        return redirect(Localisation::url('candidat.candidature', ['candidature' => $candidature->id]));
    }

    protected function trouver(string $slug): Offre
    {
        return Offre::query()->visibles()->where('slug', $slug)->firstOrFail();
    }
}
