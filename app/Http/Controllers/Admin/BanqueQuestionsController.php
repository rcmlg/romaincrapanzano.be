<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BanqueQuestions;
use App\Models\Question;
use App\Support\Localisation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BanqueQuestionsController extends Controller
{
    public function create(): Response
    {
        return $this->formulaire(new BanqueQuestions(['contenu' => []]));
    }

    public function store(Request $request): RedirectResponse
    {
        $banque = DB::transaction(function () use ($request) {
            [$donnees, $questions] = $this->donnees($request);
            $banque = BanqueQuestions::create([...$donnees, 'auteur_id' => $request->user()->id]);
            $this->synchroniser($banque, $questions);

            return $banque;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Banque de questions créée.']);

        return to_route('admin.recrutement.banques.edit', $banque);
    }

    public function edit(BanqueQuestions $banque): Response
    {
        return $this->formulaire($banque->load('questions'));
    }

    public function update(Request $request, BanqueQuestions $banque): RedirectResponse
    {
        DB::transaction(function () use ($request, $banque) {
            [$donnees, $questions] = $this->donnees($request, $banque);
            $banque->update($donnees);
            $this->synchroniser($banque, $questions);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Questions enregistrées.']);

        return back();
    }

    public function destroy(BanqueQuestions $banque): RedirectResponse
    {
        if ($banque->tests()->exists()) {
            return back()->withErrors(['banque' => 'Cette banque sert à un test : retire-la du test avant de la supprimer.']);
        }

        $banque->questions->each(fn (Question $q) => $q->image && Storage::disk('public')->delete($q->image));
        $banque->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Banque supprimée.']);

        return to_route('admin.recrutement.tests.index');
    }

    public function image(Request $request, BanqueQuestions $banque): JsonResponse
    {
        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072']]);
        $chemin = $request->file('image')->store("questions/{$banque->id}", 'public');

        return response()->json(['chemin' => $chemin, 'url' => Storage::disk('public')->url($chemin)]);
    }

    protected function formulaire(BanqueQuestions $banque): Response
    {
        $locales = Localisation::locales();

        return Inertia::render('admin/recrutement/Banque', [
            'banque' => [
                'id' => $banque->id,
                'slug' => $banque->slug ?? '',
                'contenu' => collect($locales)->mapWithKeys(fn ($l) => [$l => [
                    'nom' => $banque->contenuPour($l)['nom'] ?? '',
                    'description' => $banque->contenuPour($l)['description'] ?? '',
                ]]),
                'questions' => $banque->exists ? $banque->questions->map(fn (Question $q) => [
                    'id' => $q->id,
                    'bonne_reponse' => $q->bonne_reponse,
                    'image' => $q->image,
                    'image_url' => $q->urlImage(),
                    'contenu' => collect($locales)->mapWithKeys(fn ($l) => [$l => [
                        'texte' => $q->contenuPour($l)['texte'] ?? '',
                        'options' => array_values($q->contenuPour($l)['options'] ?? []),
                        'explication' => $q->contenuPour($l)['explication'] ?? '',
                    ]]),
                ])->values() : [],
                'tests' => $banque->exists ? $banque->tests()->get()->map(fn ($t) => ['id' => $t->id, 'titre' => $t->tr('titre', 'fr') ?? $t->slug]) : [],
            ],
        ]);
    }

    protected function donnees(Request $request, ?BanqueQuestions $banque = null): array
    {
        $v = $request->validate([
            'slug' => ['required', 'alpha_dash', 'max:80', Rule::unique('banques_questions', 'slug')->ignore($banque?->id)],
            'contenu' => ['array'],
            'contenu.*.nom' => ['nullable', 'string', 'max:150'],
            'contenu.*.description' => ['nullable', 'string', 'max:2000'],
            'questions' => ['array', 'max:500'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.bonne_reponse' => ['required', 'integer', 'min:0', 'max:9'],
            'questions.*.image' => ['nullable', 'string', 'max:255'],
            'questions.*.contenu' => ['required', 'array'],
            'questions.*.contenu.*.texte' => ['nullable', 'string', 'max:2000'],
            'questions.*.contenu.*.options' => ['nullable', 'array', 'max:10'],
            'questions.*.contenu.*.options.*' => ['nullable', 'string', 'max:500'],
            'questions.*.contenu.*.explication' => ['nullable', 'string', 'max:2000'],
        ]);

        $locales = Localisation::locales();
        $contenu = [];

        foreach ($locales as $l) {
            $entree = array_filter([
                'nom' => trim((string) ($v['contenu'][$l]['nom'] ?? '')),
                'description' => trim((string) ($v['contenu'][$l]['description'] ?? '')),
            ]);

            if ($entree) {
                $contenu[$l] = $entree;
            }
        }

        if (! $contenu) {
            throw ValidationException::withMessages(['contenu' => 'Donne un nom à la banque dans au moins une langue.']);
        }

        $questions = [];
        $erreurs = [];

        foreach ($v['questions'] ?? [] as $i => $q) {
            $traduit = [];
            $nombres = [];

            foreach ($locales as $l) {
                $c = $q['contenu'][$l] ?? [];
                $texte = trim((string) ($c['texte'] ?? ''));
                $options = array_map(fn ($o) => trim((string) $o), array_values($c['options'] ?? []));

                if ($texte === '' && ! array_filter($options)) {
                    continue;
                }

                if ($texte === '' || count(array_filter($options, fn ($o) => $o !== '')) !== count($options) || count($options) < 2) {
                    $erreurs["questions.{$i}"] = 'Question '.($i + 1).' ('.strtoupper($l).') : il faut un énoncé et au moins deux réponses, sans case vide.';

                    continue;
                }

                $nombres[$l] = count($options);
                $traduit[$l] = array_filter([
                    'texte' => $texte,
                    'options' => $options,
                    'explication' => trim((string) ($c['explication'] ?? '')),
                ], fn ($x) => $x !== '');
            }

            if (! $traduit && ! isset($erreurs["questions.{$i}"])) {
                $erreurs["questions.{$i}"] = 'Question '.($i + 1).' : vide.';
            } elseif (count(array_unique($nombres)) > 1) {
                $erreurs["questions.{$i}"] = 'Question '.($i + 1).' : le nombre de réponses doit être le même dans chaque langue.';
            } elseif ($nombres && (int) $q['bonne_reponse'] >= reset($nombres)) {
                $erreurs["questions.{$i}"] = 'Question '.($i + 1).' : la bonne réponse choisie n\'existe pas.';
            }

            $questions[] = [
                'id' => $q['id'] ?? null,
                'contenu' => $traduit,
                'bonne_reponse' => (int) $q['bonne_reponse'],
                'image' => $banque && filled($q['image'] ?? null) && str_starts_with($q['image'], "questions/{$banque->id}/") && ! str_contains($q['image'], '..') ? $q['image'] : null,
                'ordre' => $i,
            ];
        }

        if ($erreurs) {
            throw ValidationException::withMessages($erreurs);
        }

        return [['slug' => Str::slug($v['slug']), 'contenu' => $contenu], $questions];
    }

    protected function synchroniser(BanqueQuestions $banque, array $questions): void
    {
        $existantes = $banque->questions()->get()->keyBy('id');
        $gardees = [];

        foreach ($questions as $q) {
            $question = $q['id'] ? $existantes->get($q['id']) : null;
            $attributs = collect($q)->except('id')->all();

            if ($question) {
                if ($question->image && $question->image !== $attributs['image']) {
                    Storage::disk('public')->delete($question->image);
                }

                $question->update($attributs);
            } else {
                $question = $banque->questions()->create($attributs);
            }

            $gardees[] = $question->id;
        }

        $existantes->except($gardees)->each(function (Question $q) {
            if ($q->image) {
                Storage::disk('public')->delete($q->image);
            }

            $q->delete();
        });
    }
}
