<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatutFormulaire;
use App\Enums\StatutReponse;
use App\Http\Controllers\Controller;
use App\Models\Formulaire;
use App\Support\Localisation;
use App\Support\Recrutement\SchemaFormulaire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class FormulaireController extends Controller
{
    public function index(): Response
    {
        $formulaires = Formulaire::query()
            ->withCount([
                'reponses as reponses_libres' => fn ($q) => $q->whereDoesntHave('candidature'),
                'reponses as nouvelles' => fn ($q) => $q->whereDoesntHave('candidature')->where('statut', StatutReponse::Nouvelle),
                'offres',
            ])
            ->latest('updated_at')
            ->get()
            ->map(fn (Formulaire $f) => [
                'id' => $f->id,
                'nom' => $f->nom,
                'slug' => $f->slug,
                'statut' => $f->statut->value,
                'public' => $f->public,
                'langues' => $f->langues(),
                'champs' => count($f->champsSaisie()),
                'reponses' => $f->reponses_libres,
                'nouvelles' => $f->nouvelles,
                'offres' => $f->offres_count,
                'url' => $f->public && $f->statut === StatutFormulaire::Publie ? Localisation::url('formulaires.show', ['slug' => $f->slug], $f->langue) : null,
                'modifie_le' => $f->updated_at->toIso8601String(),
            ]);

        return Inertia::render('admin/formulaires/Index', ['formulaires' => $formulaires]);
    }

    public function create(): Response
    {
        return $this->constructeur(new Formulaire([
            'nom' => '',
            'slug' => '',
            'langue' => 'fr',
            'statut' => StatutFormulaire::Brouillon,
            'public' => true,
            'champs' => [],
            'traductions' => [],
            'reglages' => SchemaFormulaire::reglagesParDefaut(),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $formulaire = Formulaire::create([...$this->donnees($request), 'auteur_id' => $request->user()->id]);
        $this->toast('Formulaire créé.');

        return to_route('admin.formulaires.edit', $formulaire);
    }

    public function edit(Formulaire $formulaire): Response
    {
        return $this->constructeur($formulaire);
    }

    public function update(Request $request, Formulaire $formulaire): RedirectResponse
    {
        $formulaire->update($this->donnees($request, $formulaire));
        $this->toast('Formulaire enregistré.');

        return back();
    }

    public function dupliquer(Formulaire $formulaire): RedirectResponse
    {
        $base = Str::limit($formulaire->slug, 70, '').'-copie';
        $slug = $base;

        for ($i = 2; Formulaire::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        $copie = $formulaire->replicate(['auteur_id']);
        $copie->fill(['nom' => $formulaire->nom.' (copie)', 'slug' => $slug, 'statut' => StatutFormulaire::Brouillon, 'auteur_id' => auth()->id()])->save();
        $this->toast('Copie créée en brouillon.');

        return to_route('admin.formulaires.edit', $copie);
    }

    public function destroy(Formulaire $formulaire): RedirectResponse
    {
        if ($formulaire->offres()->exists()) {
            return back()->withErrors(['formulaire' => 'Ce formulaire sert à une offre. Retire-le de l\'offre avant de le supprimer.']);
        }

        $formulaire->delete();
        $this->toast('Formulaire et réponses supprimés.');

        return to_route('admin.formulaires.index');
    }

    protected function constructeur(Formulaire $formulaire): Response
    {
        return Inertia::render('admin/formulaires/Constructeur', [
            'formulaire' => [
                'id' => $formulaire->id,
                'nom' => $formulaire->nom,
                'slug' => $formulaire->slug,
                'langue' => $formulaire->langue,
                'description' => $formulaire->description,
                'statut' => $formulaire->statut->value,
                'public' => $formulaire->public,
                'champs' => $formulaire->champs ?? [],
                'traductions' => (object) ($formulaire->traductions ?? []),
                'reglages' => [...SchemaFormulaire::reglagesParDefaut(), ...($formulaire->reglages ?? [])],
                'reponses' => $formulaire->exists ? $formulaire->reponses()->whereDoesntHave('candidature')->count() : 0,
                'offres' => $formulaire->exists ? $formulaire->offres()->get(['id', 'slug'])->all() : [],
                'url' => $formulaire->exists && $formulaire->public ? Localisation::url('formulaires.show', ['slug' => $formulaire->slug], $formulaire->langue) : null,
            ],
        ]);
    }

    protected function donnees(Request $request, ?Formulaire $formulaire = null): array
    {
        $v = $request->validate(SchemaFormulaire::reglesDefinition($formulaire));
        $champs = SchemaFormulaire::normaliserChamps($v['champs'] ?? []);

        return [
            'nom' => $v['nom'],
            'slug' => Str::slug($v['slug']),
            'langue' => $v['langue'],
            'description' => $v['description'] ?? null,
            'statut' => $v['statut'],
            'public' => (bool) ($v['public'] ?? false),
            'champs' => $champs,
            'traductions' => SchemaFormulaire::normaliserTraductions($v['traductions'] ?? [], $champs, $v['langue']),
            'reglages' => SchemaFormulaire::normaliserReglages($v['reglages'] ?? []),
        ];
    }

    protected function toast(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
    }
}
