<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModeOffre;
use App\Enums\PeriodeSalaire;
use App\Enums\StatutCandidature;
use App\Enums\StatutOffre;
use App\Enums\Teletravail;
use App\Enums\Temps;
use App\Enums\TypeOffre;
use App\Http\Controllers\Controller;
use App\Models\Formulaire;
use App\Models\Offre;
use App\Models\Projet;
use App\Models\Test;
use App\Support\HeureLocale;
use App\Support\Localisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OffreController extends Controller
{
    public function index(): Response
    {
        $offres = Offre::query()
            ->with('projet')
            ->withCount([
                'candidatures',
                'candidatures as a_examiner' => fn ($q) => $q->whereIn('statut', [StatutCandidature::Envoyee, StatutCandidature::Examen]),
                'candidatures as acceptees' => fn ($q) => $q->where('statut', StatutCandidature::Acceptee),
            ])
            ->latest('updated_at')
            ->get()
            ->map(fn (Offre $o) => [
                'id' => $o->id,
                'titre' => $o->tr('titre', 'fr') ?? $o->slug,
                'slug' => $o->slug,
                'statut' => $o->statut->value,
                'type' => $o->type->value,
                'mode' => $o->mode->value,
                'recruteur' => $o->recruteur(),
                'langues' => $o->langues ?? [],
                'langues_incompletes' => $o->languesIncompletes(),
                'candidatures' => $o->candidatures_count,
                'a_examiner' => $o->a_examiner,
                'acceptees' => $o->acceptees,
                'places' => $o->places,
                'ferme_le' => $o->ferme_le?->toIso8601String(),
                'programmee_le' => $o->programmeeLe(),
                'url' => $o->estVisible() ? Localisation::url('recrutement.offre', ['slug' => $o->slug], $o->langueAffichee('fr')) : null,
            ]);

        return Inertia::render('admin/recrutement/Offres', ['offres' => $offres]);
    }

    public function create(): Response
    {
        return $this->formulaire(new Offre([
            'mode' => ModeOffre::Continue,
            'statut' => StatutOffre::Brouillon,
            'type' => TypeOffre::Benevolat,
            'teletravail' => Teletravail::Distance,
            'temps' => Temps::Flexible,
            'langues' => ['fr'],
            'contenu' => [],
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        [$donnees, $tests] = $this->donnees($request);

        $offre = DB::transaction(function () use ($donnees, $tests, $request) {
            $offre = Offre::create([...$donnees, 'auteur_id' => $request->user()->id]);
            $offre->tests()->sync($tests);

            return $offre;
        });

        $this->toast('Offre créée.');

        return to_route('admin.recrutement.offres.edit', $offre);
    }

    public function edit(Offre $offre): Response
    {
        return $this->formulaire($offre->load('tests'));
    }

    public function update(Request $request, Offre $offre): RedirectResponse
    {
        [$donnees, $tests] = $this->donnees($request, $offre);

        DB::transaction(function () use ($offre, $donnees, $tests) {
            $offre->update($donnees);
            $offre->tests()->sync($tests);
        });

        $this->toast('Offre enregistrée.');

        return back();
    }

    public function destroy(Offre $offre): RedirectResponse
    {
        if ($offre->candidatures()->exists()) {
            return back()->withErrors(['offre' => 'Des candidatures existent : ferme l\'offre au lieu de la supprimer. Elles seront effacées 6 mois après leur clôture.']);
        }

        $offre->delete();
        $this->toast('Offre supprimée.');

        return to_route('admin.recrutement.offres.index');
    }

    protected function formulaire(Offre $offre): Response
    {
        $contenu = collect(Localisation::locales())->mapWithKeys(fn ($l) => [$l => [
            'titre' => $offre->contenuPour($l)['titre'] ?? '',
            'resume' => $offre->contenuPour($l)['resume'] ?? '',
            'description' => $offre->contenuPour($l)['description'] ?? '',
            'missions' => array_values($offre->contenuPour($l)['missions'] ?? []),
            'profil' => array_values($offre->contenuPour($l)['profil'] ?? []),
            'avantages' => array_values($offre->contenuPour($l)['avantages'] ?? []),
        ]]);

        return Inertia::render('admin/recrutement/Offre', [
            'offre' => [
                'id' => $offre->id,
                'slug' => $offre->slug ?? '',
                'mode' => $offre->mode->value,
                'statut' => $offre->statut->value,
                'type' => $offre->type->value,
                'projet_id' => $offre->projet_id,
                'employeur' => $offre->employeur ?? '',
                'lieu' => $offre->lieu ?? '',
                'teletravail' => $offre->teletravail->value,
                'temps' => $offre->temps->value,
                'heures_semaine' => $offre->heures_semaine,
                'salaire_min' => $offre->salaire_min,
                'salaire_max' => $offre->salaire_max,
                'salaire_periode' => $offre->salaire_periode?->value,
                'langues' => $offre->langues ?? ['fr'],
                'contenu' => $contenu,
                'formulaire_id' => $offre->formulaire_id,
                'tests' => $offre->exists ? $offre->tests->pluck('id')->all() : [],
                'places' => $offre->places,
                'ouvre_le' => HeureLocale::pourChamp($offre->ouvre_le),
                'ferme_le' => HeureLocale::pourChamp($offre->ferme_le),
                'programmee_le' => $offre->programmeeLe(),
                'score_min' => $offre->score_min,
                'candidatures' => $offre->exists ? $offre->candidatures()->count() : 0,
                'url' => $offre->exists && $offre->estVisible() ? Localisation::url('recrutement.offre', ['slug' => $offre->slug], $offre->langueAffichee('fr')) : null,
            ],
            'projets' => Projet::query()->ordonnes()->get(['id', 'nom'])->map(fn ($p) => ['id' => $p->id, 'nom' => $p->nom]),
            'formulaires' => Formulaire::query()->orderBy('nom')->get()->map(fn ($f) => [
                'id' => $f->id,
                'nom' => $f->nom,
                'statut' => $f->statut->value,
                'langues' => $f->langues(),
            ]),
            'tests' => Test::query()->latest()->get()->map(fn ($t) => [
                'id' => $t->id,
                'titre' => $t->tr('titre', 'fr') ?? $t->slug,
                'langues' => $t->langues ?? [],
                'questions' => $t->nombreTire(),
            ]),
        ]);
    }

    protected function donnees(Request $request, ?Offre $offre = null): array
    {
        $locales = Localisation::locales();

        $v = $request->validate([
            'slug' => ['required', 'alpha_dash', 'max:80', Rule::unique('offres', 'slug')->ignore($offre?->id)],
            'mode' => ['required', Rule::enum(ModeOffre::class)],
            'statut' => ['required', Rule::enum(StatutOffre::class)],
            'type' => ['required', Rule::enum(TypeOffre::class)],
            'projet_id' => ['nullable', 'integer', 'exists:projets,id'],
            'employeur' => ['nullable', 'string', 'max:150'],
            'lieu' => ['nullable', 'string', 'max:150'],
            'teletravail' => ['required', Rule::enum(Teletravail::class)],
            'temps' => ['required', Rule::enum(Temps::class)],
            'heures_semaine' => ['nullable', 'integer', 'min:1', 'max:80'],
            'salaire_min' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'salaire_max' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'gte:salaire_min'],
            'salaire_periode' => ['nullable', 'required_with:salaire_min,salaire_max', Rule::enum(PeriodeSalaire::class)],
            'langues' => ['required', 'array', 'min:1'],
            'langues.*' => [Rule::in($locales)],
            'contenu' => ['array'],
            'contenu.*.titre' => ['nullable', 'string', 'max:150'],
            'contenu.*.resume' => ['nullable', 'string', 'max:300'],
            'contenu.*.description' => ['nullable', 'string', 'max:20000'],
            'contenu.*.missions' => ['nullable', 'array', 'max:20'],
            'contenu.*.missions.*' => ['nullable', 'string', 'max:300'],
            'contenu.*.profil' => ['nullable', 'array', 'max:20'],
            'contenu.*.profil.*' => ['nullable', 'string', 'max:300'],
            'contenu.*.avantages' => ['nullable', 'array', 'max:20'],
            'contenu.*.avantages.*' => ['nullable', 'string', 'max:300'],
            'formulaire_id' => ['nullable', 'integer', 'exists:formulaires,id'],
            'tests' => ['array'],
            'tests.*' => ['integer', 'exists:tests,id'],
            'places' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'ouvre_le' => ['nullable', 'date'],
            'ferme_le' => ['nullable', 'date', 'after:ouvre_le'],
            'score_min' => ['nullable', 'integer', 'min:0', 'max:100'],
        ], [], [
            'salaire_max' => 'salaire maximum',
            'salaire_min' => 'salaire minimum',
            'ferme_le' => 'date de clôture',
            'ouvre_le' => 'date d\'ouverture',
        ]);

        $langues = array_values(array_intersect($locales, $v['langues']));
        $liste = fn ($valeurs) => array_values(array_filter(array_map(fn ($x) => trim((string) $x), (array) $valeurs), fn ($x) => $x !== ''));
        $contenu = [];

        foreach ($langues as $l) {
            $c = $v['contenu'][$l] ?? [];
            $contenu[$l] = array_filter([
                'titre' => trim((string) ($c['titre'] ?? '')),
                'resume' => trim((string) ($c['resume'] ?? '')),
                'description' => trim((string) ($c['description'] ?? '')),
                'missions' => $liste($c['missions'] ?? []),
                'profil' => $liste($c['profil'] ?? []),
                'avantages' => $liste($c['avantages'] ?? []),
            ], fn ($x) => $x !== '' && $x !== []);
        }

        $donnees = [
            ...collect(['mode', 'statut', 'type', 'projet_id', 'teletravail', 'temps', 'heures_semaine', 'salaire_min', 'salaire_max', 'salaire_periode', 'formulaire_id', 'places', 'score_min'])->mapWithKeys(fn ($c) => [$c => $v[$c] ?? null])->all(),
            'ouvre_le' => HeureLocale::lire($v['ouvre_le'] ?? null),
            'ferme_le' => HeureLocale::lire($v['ferme_le'] ?? null),
            'slug' => Str::slug($v['slug']),
            'employeur' => filled($v['employeur'] ?? null) ? trim($v['employeur']) : null,
            'lieu' => filled($v['lieu'] ?? null) ? trim($v['lieu']) : null,
            'langues' => $langues,
            'contenu' => $contenu,
        ];

        if (blank($donnees['salaire_min']) && blank($donnees['salaire_max'])) {
            $donnees['salaire_periode'] = null;
        }

        if ($donnees['statut'] === StatutOffre::Ouverte->value) {
            $this->verifierPublication($donnees);
        }

        $tests = collect($v['tests'] ?? [])->values()->mapWithKeys(fn ($id, $i) => [$id => ['ordre' => $i]])->all();

        return [$donnees, $tests];
    }

    protected function verifierPublication(array $donnees): void
    {
        $erreurs = [];
        $essai = new Offre(['langues' => $donnees['langues'], 'contenu' => $donnees['contenu']]);

        if ($manquantes = $essai->languesIncompletes()) {
            $erreurs['contenu'] = 'Titre, résumé et description à compléter en : '.strtoupper(implode(', ', $manquantes)).'.';
        }

        if (TypeOffre::from($donnees['type'])->estRemunere() && blank($donnees['employeur'])) {
            $erreurs['employeur'] = 'Indique qui recrute : une offre rémunérée ne peut pas être ouverte sans employeur.';
        }

        if ($donnees['mode'] === ModeOffre::Session->value && blank($donnees['ferme_le'])) {
            $erreurs['ferme_le'] = 'Une session a besoin d\'une date de clôture.';
        }

        if ($erreurs) {
            throw ValidationException::withMessages($erreurs);
        }
    }

    protected function toast(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
    }
}
