<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BanqueQuestions;
use App\Models\Test;
use App\Support\Localisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TestController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/recrutement/Tests', [
            'tests' => Test::query()->withCount(['tentatives', 'offres'])->latest()->get()->map(fn (Test $t) => [
                'id' => $t->id,
                'titre' => $t->tr('titre', 'fr') ?? $t->slug,
                'langues' => $t->langues ?? [],
                'questions' => $t->nombreTire(),
                'duree_minutes' => $t->duree_minutes,
                'seuil' => $t->seuil,
                'essais_max' => $t->essais_max,
                'tentatives' => $t->tentatives_count,
                'offres' => $t->offres_count,
            ]),
            'banques' => BanqueQuestions::query()->withCount(['questions', 'tests'])->latest()->get()->map(fn (BanqueQuestions $b) => [
                'id' => $b->id,
                'nom' => $b->tr('nom', 'fr') ?? $b->slug,
                'langues' => array_keys($b->contenu ?? []),
                'questions' => $b->questions_count,
                'tests' => $b->tests_count,
            ]),
        ]);
    }

    public function create(): Response
    {
        return $this->formulaire(new Test(['langues' => ['fr'], 'contenu' => [], 'essais_max' => 1, 'seuil' => 70, 'melanger' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        [$donnees, $banques] = $this->donnees($request);

        $test = DB::transaction(function () use ($donnees, $banques, $request) {
            $test = Test::create([...$donnees, 'auteur_id' => $request->user()->id]);
            $test->banques()->sync($banques);

            return $test;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Test créé.']);

        return to_route('admin.recrutement.tests.edit', $test);
    }

    public function edit(Test $test): Response
    {
        return $this->formulaire($test->load('banques'));
    }

    public function update(Request $request, Test $test): RedirectResponse
    {
        [$donnees, $banques] = $this->donnees($request, $test);

        DB::transaction(function () use ($test, $donnees, $banques) {
            $test->update($donnees);
            $test->banques()->sync($banques);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Test enregistré.']);

        return back();
    }

    public function destroy(Test $test): RedirectResponse
    {
        if ($test->tentatives()->exists()) {
            return back()->withErrors(['test' => 'Des candidats ont déjà passé ce test : retire-le des offres au lieu de le supprimer.']);
        }

        $test->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Test supprimé.']);

        return to_route('admin.recrutement.tests.index');
    }

    protected function formulaire(Test $test): Response
    {
        return Inertia::render('admin/recrutement/Test', [
            'test' => [
                'id' => $test->id,
                'slug' => $test->slug ?? '',
                'langues' => $test->langues ?? ['fr'],
                'contenu' => collect(Localisation::locales())->mapWithKeys(fn ($l) => [$l => [
                    'titre' => $test->contenuPour($l)['titre'] ?? '',
                    'intro' => $test->contenuPour($l)['intro'] ?? '',
                ]]),
                'duree_minutes' => $test->duree_minutes,
                'essais_max' => $test->essais_max,
                'seuil' => $test->seuil,
                'nombre_questions' => $test->nombre_questions,
                'melanger' => $test->melanger,
                'banques' => $test->exists ? $test->banques->pluck('id')->all() : [],
                'tentatives' => $test->exists ? $test->tentatives()->count() : 0,
            ],
            'banques' => BanqueQuestions::query()->withCount('questions')->orderBy('slug')->get()->map(fn ($b) => [
                'id' => $b->id,
                'nom' => $b->tr('nom', 'fr') ?? $b->slug,
                'questions' => $b->questions_count,
                'langues' => array_keys($b->contenu ?? []),
            ]),
        ]);
    }

    protected function donnees(Request $request, ?Test $test = null): array
    {
        $locales = Localisation::locales();

        $v = $request->validate([
            'slug' => ['required', 'alpha_dash', 'max:80', Rule::unique('tests', 'slug')->ignore($test?->id)],
            'langues' => ['required', 'array', 'min:1'],
            'langues.*' => [Rule::in($locales)],
            'contenu' => ['array'],
            'contenu.*.titre' => ['nullable', 'string', 'max:150'],
            'contenu.*.intro' => ['nullable', 'string', 'max:5000'],
            'duree_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'essais_max' => ['required', 'integer', 'min:1', 'max:10'],
            'seuil' => ['required', 'integer', 'min:0', 'max:100'],
            'nombre_questions' => ['nullable', 'integer', 'min:1', 'max:500'],
            'melanger' => ['boolean'],
            'banques' => ['array'],
            'banques.*' => ['integer', 'exists:banques_questions,id'],
        ]);

        $langues = array_values(array_intersect($locales, $v['langues']));
        $contenu = [];

        foreach ($langues as $l) {
            $titre = trim((string) ($v['contenu'][$l]['titre'] ?? ''));

            if ($titre === '') {
                throw ValidationException::withMessages(["contenu.{$l}.titre" => 'Titre manquant en '.strtoupper($l).'.']);
            }

            $contenu[$l] = array_filter(['titre' => $titre, 'intro' => trim((string) ($v['contenu'][$l]['intro'] ?? ''))]);
        }

        return [[
            'slug' => Str::slug($v['slug']),
            'langues' => $langues,
            'contenu' => $contenu,
            'duree_minutes' => $v['duree_minutes'] ?? null,
            'essais_max' => $v['essais_max'],
            'seuil' => $v['seuil'],
            'nombre_questions' => $v['nombre_questions'] ?? null,
            'melanger' => (bool) ($v['melanger'] ?? false),
        ], $v['banques'] ?? []];
    }
}
