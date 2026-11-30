<?php

namespace App\Http\Requests\Admin;

use App\Enums\Categorie;
use App\Enums\Etat;
use App\Enums\Secteur;
use App\Models\Projet;
use App\Support\Localisation;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $projet = $this->route('projet');
        $annees = ['nullable', 'integer', 'between:1980,'.(now()->year + 1)];

        $regles = [
            'nom' => ['required', 'string', 'max:120'],
            'client' => ['nullable', 'string', 'max:120'],
            'categorie' => ['required', Rule::enum(Categorie::class)],
            'secteur' => ['required', Rule::enum(Secteur::class)],
            'avancement' => ['required', 'integer', 'between:0,'.config('avancement.max')],
            'etat' => ['sometimes', 'required', Rule::enum(Etat::class)],
            'technologies' => ['nullable', 'array', 'max:15'],
            'technologies.*' => ['string', 'max:40'],
            'annee_debut' => $annees,
            'annee_fin' => [...$annees, Rule::when($this->filled('annee_debut'), ['gte:annee_debut'])],
            'lien' => ['nullable', 'url:http,https', 'max:255'],
            'mis_en_avant' => ['boolean'],
            'ordre' => ['nullable', 'integer', 'between:0,9999'],
            'notes_internes' => ['nullable', 'string', 'max:5000'],
        ];

        foreach (Localisation::locales() as $l) {
            $regles["accroche.{$l}"] = ['nullable', 'string', 'max:200'];
            $regles["description.{$l}"] = ['nullable', 'string', 'max:20000'];
            $regles["role.{$l}"] = ['nullable', 'string', 'max:150'];
            $regles["slug.{$l}"] = ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                function (string $attribut, mixed $valeur, Closure $echec) use ($l, $projet) {
                    $existe = Projet::query()
                        ->parSlug((string) $valeur, $l)
                        ->when($projet, fn ($q) => $q->whereKeyNot($projet->id))
                        ->exists();

                    if ($existe) {
                        $echec('Ce slug est déjà utilisé dans cette langue.');
                    }
                }];
        }

        return $regles;
    }

    public function attributes(): array
    {
        return [
            'categorie' => 'catégorie',
            'etat' => 'état',
            'annee_debut' => 'année de début',
            'annee_fin' => 'année de fin',
            'technologies.*' => 'technologie',
            'notes_internes' => 'notes internes',
        ];
    }
}
