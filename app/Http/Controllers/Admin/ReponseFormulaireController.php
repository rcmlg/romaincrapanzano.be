<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatutReponse;
use App\Http\Controllers\Controller;
use App\Models\Formulaire;
use App\Models\ReponseFormulaire;
use App\Support\HeureLocale;
use App\Support\Recrutement\SchemaFormulaire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReponseFormulaireController extends Controller
{
    public function index(Request $request, Formulaire $formulaire): Response
    {
        $statut = $request->enum('statut', StatutReponse::class);
        $champs = collect($formulaire->champsSaisieLocalises($formulaire->langue))->take(3);

        $reponses = $formulaire->reponses()
            ->whereDoesntHave('candidature')
            ->when($statut, fn ($q) => $q->where('statut', $statut))
            ->latest()
            ->paginate(30)
            ->withQueryString()
            ->through(fn (ReponseFormulaire $r) => [
                'id' => $r->id,
                'statut' => $r->statut->value,
                'langue' => $r->langue,
                'recue_le' => $r->created_at->toIso8601String(),
                'apercu' => $champs->map(fn ($c) => SchemaFormulaire::afficher($c, $r->donnees[$c['id']] ?? null))->all(),
            ]);

        return Inertia::render('admin/formulaires/Reponses', [
            'formulaire' => ['id' => $formulaire->id, 'nom' => $formulaire->nom],
            'colonnes' => $champs->pluck('libelle')->all(),
            'reponses' => $reponses,
            'filtres' => ['statut' => $statut?->value],
        ]);
    }

    public function show(Formulaire $formulaire, ReponseFormulaire $reponse): Response
    {
        abort_if($reponse->candidature()->exists(), 404);

        if ($reponse->statut === StatutReponse::Nouvelle) {
            $reponse->update(['statut' => StatutReponse::Lue]);
        }

        return Inertia::render('admin/formulaires/Reponse', [
            'formulaire' => ['id' => $formulaire->id, 'nom' => $formulaire->nom],
            'reponse' => [
                'id' => $reponse->id,
                'statut' => $reponse->statut->value,
                'langue' => $reponse->langue,
                'notes_internes' => $reponse->notes_internes,
                'recue_le' => $reponse->created_at->toIso8601String(),
                'traite_par' => $reponse->traitePar?->name,
                'traite_le' => $reponse->traite_le?->toIso8601String(),
                'lignes' => self::lignes($formulaire, $reponse->donnees ?? []),
            ],
        ]);
    }

    public function update(Request $request, Formulaire $formulaire, ReponseFormulaire $reponse): RedirectResponse
    {
        $v = $request->validate([
            'statut' => ['required', Rule::enum(StatutReponse::class)],
            'notes_internes' => ['nullable', 'string', 'max:5000'],
        ]);

        $reponse->fill($v);

        if ($reponse->isDirty('statut') && $reponse->statut === StatutReponse::Traitee) {
            $reponse->fill(['traite_par' => $request->user()->id, 'traite_le' => now()]);
        }

        $reponse->save();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Réponse mise à jour.']);

        return back();
    }

    public function destroy(Formulaire $formulaire, ReponseFormulaire $reponse): RedirectResponse
    {
        abort_if($reponse->candidature()->exists(), 404);

        $reponse->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Réponse supprimée.']);

        return to_route('admin.formulaires.reponses.index', $formulaire);
    }

    public function export(Formulaire $formulaire): StreamedResponse
    {
        $champs = $formulaire->champsSaisieLocalises($formulaire->langue);
        $nom = 'reponses-'.$formulaire->slug.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($formulaire, $champs) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            fputcsv($sortie, ['N°', 'Reçue le', 'Langue', 'Statut', ...array_column($champs, 'libelle')], ';');

            $formulaire->reponses()->whereDoesntHave('candidature')->orderBy('id')->chunk(200, function ($reponses) use ($sortie, $champs) {
                foreach ($reponses as $r) {
                    fputcsv($sortie, [
                        $r->id,
                        HeureLocale::locale($r->created_at)->format('Y-m-d H:i'),
                        $r->langue,
                        $r->statut->value,
                        ...array_map(fn ($c) => self::cellule(SchemaFormulaire::afficher($c, $r->donnees[$c['id']] ?? null)), $champs),
                    ], ';');
                }
            });

            fclose($sortie);
        }, $nom, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function lignes(Formulaire $formulaire, array $donnees, ?string $locale = null): array
    {
        return array_map(fn (array $c) => [
            'type' => $c['type'],
            'libelle' => $c['libelle'],
            'valeur' => SchemaFormulaire::estSaisie($c['type']) ? SchemaFormulaire::afficher($c, $donnees[$c['id']] ?? null) : null,
        ], $formulaire->localise($locale ?? $formulaire->langue)['champs']);
    }

    protected static function cellule(string $valeur): string
    {
        return preg_match('/^[=+\-@\t\r]/', $valeur) ? "'".$valeur : $valeur;
    }
}
