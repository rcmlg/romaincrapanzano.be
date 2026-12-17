<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatutCandidature;
use App\Http\Controllers\Controller;
use App\Models\ReponseType;
use App\Support\Localisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReponseTypeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/recrutement/ReponsesTypes', [
            'reponses' => ReponseType::query()->orderBy('ordre')->orderBy('id')->get()->map(fn (ReponseType $r) => [
                'id' => $r->id,
                'statut' => $r->statut?->value,
                'ordre' => $r->ordre,
                'contenu' => collect(Localisation::locales())->mapWithKeys(fn ($l) => [$l => [
                    'titre' => $r->contenuPour($l)['titre'] ?? '',
                    'texte' => $r->contenuPour($l)['texte'] ?? '',
                ]]),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        ReponseType::create([...$this->donnees($request), 'auteur_id' => $request->user()->id]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Réponse type ajoutée.']);

        return back();
    }

    public function update(Request $request, ReponseType $reponseType): RedirectResponse
    {
        $reponseType->update($this->donnees($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Réponse type enregistrée.']);

        return back();
    }

    public function destroy(ReponseType $reponseType): RedirectResponse
    {
        $reponseType->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Réponse type supprimée.']);

        return back();
    }

    protected function donnees(Request $request): array
    {
        $v = $request->validate([
            'statut' => ['nullable', Rule::enum(StatutCandidature::class)],
            'ordre' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'contenu' => ['required', 'array'],
            'contenu.*.titre' => ['nullable', 'string', 'max:120'],
            'contenu.*.texte' => ['nullable', 'string', 'max:5000'],
        ]);

        $contenu = [];

        foreach (Localisation::locales() as $l) {
            $titre = trim((string) ($v['contenu'][$l]['titre'] ?? ''));
            $texte = trim((string) ($v['contenu'][$l]['texte'] ?? ''));

            if ($titre !== '' && $texte !== '') {
                $contenu[$l] = ['titre' => $titre, 'texte' => $texte];
            }
        }

        if (! $contenu) {
            throw ValidationException::withMessages(['contenu' => 'Remplis le titre et le texte dans au moins une langue.']);
        }

        return ['statut' => $v['statut'] ?? null, 'ordre' => (int) ($v['ordre'] ?? 0), 'contenu' => $contenu];
    }
}
