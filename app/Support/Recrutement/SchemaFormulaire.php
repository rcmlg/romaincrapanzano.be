<?php

namespace App\Support\Recrutement;

use App\Enums\StatutFormulaire;
use App\Models\Formulaire;
use App\Support\Localisation;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SchemaFormulaire
{
    public const TYPES = [
        'texte' => [true, false],
        'zone' => [true, false],
        'email' => [true, false],
        'nombre' => [true, false],
        'url' => [true, false],
        'date' => [true, false],
        'liste' => [true, true],
        'choix' => [true, true],
        'cases' => [true, true],
        'oui_non' => [true, false],
        'note' => [true, false],
        'titre' => [false, false],
        'paragraphe' => [false, false],
    ];

    public static function estSaisie(string $type): bool
    {
        return self::TYPES[$type][0] ?? false;
    }

    public static function aDesOptions(string $type): bool
    {
        return self::TYPES[$type][1] ?? false;
    }

    public static function reglagesParDefaut(): array
    {
        return [
            'max_reponses' => null,
            'ferme_le' => null,
            'message_succes' => null,
            'libelle_bouton' => null,
        ];
    }

    public static function reglesDefinition(?Formulaire $formulaire = null): array
    {
        return [
            'nom' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'alpha_dash', 'max:80', Rule::unique('formulaires', 'slug')->ignore($formulaire?->id)],
            'langue' => ['required', Rule::in(Localisation::locales())],
            'description' => ['nullable', 'string', 'max:5000'],
            'statut' => ['required', Rule::enum(StatutFormulaire::class)],
            'public' => ['boolean'],
            'traductions' => ['nullable', 'array'],
            'traductions.*.nom' => ['nullable', 'string', 'max:120'],
            'traductions.*.description' => ['nullable', 'string', 'max:5000'],
            'traductions.*.libelle_bouton' => ['nullable', 'string', 'max:60'],
            'traductions.*.message_succes' => ['nullable', 'string', 'max:2000'],
            'traductions.*.champs' => ['nullable', 'array'],
            'traductions.*.champs.*.libelle' => ['nullable', 'string', 'max:500'],
            'traductions.*.champs.*.aide' => ['nullable', 'string', 'max:2000'],
            'traductions.*.champs.*.indication' => ['nullable', 'string', 'max:200'],
            'traductions.*.champs.*.options' => ['nullable', 'array'],
            'traductions.*.champs.*.options.*' => ['nullable', 'string', 'max:200'],
            'champs' => ['present', 'array', 'max:100'],
            'champs.*.id' => ['required', 'string', 'max:40', 'distinct'],
            'champs.*.type' => ['required', Rule::in(array_keys(self::TYPES))],
            'champs.*.libelle' => ['nullable', 'string', 'max:500'],
            'champs.*.aide' => ['nullable', 'string', 'max:2000'],
            'champs.*.indication' => ['nullable', 'string', 'max:200'],
            'champs.*.obligatoire' => ['boolean'],
            'champs.*.largeur' => ['nullable', Rule::in(['pleine', 'demi'])],
            'champs.*.options' => ['nullable', 'array', 'max:50'],
            'champs.*.options.*' => ['nullable', 'string', 'max:200'],
            'champs.*.min' => ['nullable', 'numeric'],
            'champs.*.max' => ['nullable', 'numeric'],
            'reglages' => ['required', 'array'],
            'reglages.max_reponses' => ['nullable', 'integer', 'min:1'],
            'reglages.ferme_le' => ['nullable', 'date'],
            'reglages.message_succes' => ['nullable', 'string', 'max:2000'],
            'reglages.libelle_bouton' => ['nullable', 'string', 'max:60'],
        ];
    }

    public static function normaliserChamps(array $champs): array
    {
        return array_values(array_map(function (array $c) {
            $type = $c['type'];
            $champ = [
                'id' => Str::slug($c['id'], '_') ?: 'c_'.Str::lower(Str::random(6)),
                'type' => $type,
                'libelle' => trim((string) ($c['libelle'] ?? '')),
                'aide' => self::texte($c['aide'] ?? null),
                'indication' => self::texte($c['indication'] ?? null),
                'obligatoire' => self::estSaisie($type) && (bool) ($c['obligatoire'] ?? false),
                'largeur' => ($c['largeur'] ?? 'pleine') === 'demi' ? 'demi' : 'pleine',
            ];

            if (self::aDesOptions($type)) {
                $champ['options'] = array_values(array_unique(array_filter(
                    array_map(fn ($o) => trim((string) $o), $c['options'] ?? []),
                    fn ($o) => $o !== '',
                )));
            }

            if (in_array($type, ['texte', 'zone', 'nombre', 'cases'], true)) {
                $champ['min'] = isset($c['min']) && $c['min'] !== '' ? (float) $c['min'] : null;
                $champ['max'] = isset($c['max']) && $c['max'] !== '' ? (float) $c['max'] : null;
            }

            return $champ;
        }, $champs));
    }

    public static function normaliserTraductions(array $traductions, array $champs, string $base): array
    {
        $parId = collect($champs)->keyBy('id');
        $resultat = [];

        foreach ($traductions as $locale => $tr) {
            if ($locale === $base || ! in_array($locale, Localisation::locales(), true) || ! is_array($tr)) {
                continue;
            }

            $entree = array_filter([
                'nom' => self::texte($tr['nom'] ?? null),
                'description' => self::texte($tr['description'] ?? null),
                'libelle_bouton' => self::texte($tr['libelle_bouton'] ?? null),
                'message_succes' => self::texte($tr['message_succes'] ?? null),
            ]);

            foreach ((array) ($tr['champs'] ?? []) as $id => $c) {
                $champ = $parId->get($id);

                if (! $champ || ! is_array($c)) {
                    continue;
                }

                $options = array_filter(array_intersect_key(
                    array_map(fn ($v) => self::texte(is_string($v) ? $v : null), (array) ($c['options'] ?? [])),
                    array_flip($champ['options'] ?? []),
                ));

                $t = array_filter([
                    'libelle' => self::texte($c['libelle'] ?? null),
                    'aide' => self::texte($c['aide'] ?? null),
                    'indication' => self::texte($c['indication'] ?? null),
                ]);

                if ($options) {
                    $t['options'] = $options;
                }

                if ($t) {
                    $entree['champs'][$id] = $t;
                }
            }

            if ($entree) {
                $resultat[$locale] = $entree;
            }
        }

        return $resultat;
    }

    public static function normaliserReglages(array $reglages): array
    {
        $fusion = array_merge(self::reglagesParDefaut(), array_intersect_key($reglages, self::reglagesParDefaut()));
        $fusion['max_reponses'] = $fusion['max_reponses'] ? (int) $fusion['max_reponses'] : null;
        $fusion['ferme_le'] = $fusion['ferme_le'] ?: null;
        $fusion['message_succes'] = self::texte($fusion['message_succes']);
        $fusion['libelle_bouton'] = self::texte($fusion['libelle_bouton']);

        return $fusion;
    }

    public static function reglesReponses(Formulaire $formulaire): array
    {
        $regles = [];

        foreach ($formulaire->champsSaisie() as $c) {
            $cle = 'reponses.'.$c['id'];
            $base = [$c['obligatoire'] ? 'required' : 'nullable'];
            $min = $c['min'] ?? null;
            $max = $c['max'] ?? null;

            $regles[$cle] = match ($c['type']) {
                'texte' => [...$base, 'string', 'max:'.(int) ($max ?: 255), ...($min ? ['min:'.(int) $min] : [])],
                'zone' => [...$base, 'string', 'max:'.(int) ($max ?: 10000), ...($min ? ['min:'.(int) $min] : [])],
                'email' => [...$base, 'email', 'max:255'],
                'url' => [...$base, 'url', 'max:500'],
                'nombre' => [...$base, 'numeric', ...($min !== null ? ['min:'.$min] : []), ...($max !== null ? ['max:'.$max] : [])],
                'date' => [...$base, 'date'],
                'liste', 'choix' => [...$base, Rule::in($c['options'] ?? [])],
                'cases' => [...$base, 'array', ...($min ? ['min:'.(int) $min] : []), ...($max ? ['max:'.(int) $max] : [])],
                'oui_non' => $c['obligatoire'] ? ['accepted'] : ['nullable', 'boolean'],
                'note' => [...$base, 'integer', 'between:1,5'],
                default => ['nullable'],
            };

            if ($c['type'] === 'cases') {
                $regles[$cle.'.*'] = [Rule::in($c['options'] ?? [])];
            }
        }

        return $regles;
    }

    public static function nomsReponses(Formulaire $formulaire, ?string $locale = null): array
    {
        $noms = [];

        foreach ($formulaire->champsSaisieLocalises($locale) as $c) {
            $noms['reponses.'.$c['id']] = '« '.($c['libelle'] ?: $c['id']).' »';
        }

        return $noms;
    }

    public static function nettoyerReponses(Formulaire $formulaire, array $reponses): array
    {
        $propres = [];

        foreach ($formulaire->champsSaisie() as $c) {
            $valeur = $reponses[$c['id']] ?? null;
            $propres[$c['id']] = match ($c['type']) {
                'oui_non' => (bool) $valeur,
                'nombre' => $valeur === null || $valeur === '' ? null : $valeur + 0,
                'note' => $valeur === null || $valeur === '' ? null : (int) $valeur,
                'cases' => array_values((array) ($valeur ?? [])),
                default => $valeur === null ? null : trim((string) $valeur),
            };
        }

        return $propres;
    }

    public static function afficher(array $champ, mixed $valeur): string
    {
        if (isset($champ['libelles_options'], $champ['options']) && $valeur !== null && $valeur !== '') {
            $libelle = fn ($v) => ($i = array_search($v, $champ['options'], true)) === false ? $v : ($champ['libelles_options'][$i] ?? $v);
            $valeur = is_array($valeur) ? array_map($libelle, $valeur) : $libelle($valeur);
        }

        return match (true) {
            $valeur === null || $valeur === '' => '',
            is_array($valeur) => implode(', ', $valeur),
            $champ['type'] === 'oui_non' => $valeur ? 'Oui' : 'Non',
            default => (string) $valeur,
        };
    }

    public static function presenter(Formulaire $formulaire, ?string $locale = null): array
    {
        $l = $formulaire->localise($locale);

        return [
            'id' => $formulaire->id,
            'slug' => $formulaire->slug,
            'langue' => $l['langue'],
            'nom' => $l['nom'],
            'description' => $l['description'],
            'libelle_bouton' => $l['libelle_bouton'],
            'message_succes' => $l['message_succes'],
            'champs' => array_map(fn (array $c) => array_filter([
                'id' => $c['id'],
                'type' => $c['type'],
                'libelle' => $c['libelle'],
                'aide' => $c['aide'] ?? null,
                'indication' => $c['indication'] ?? null,
                'obligatoire' => $c['obligatoire'] ?? false,
                'largeur' => $c['largeur'] ?? 'pleine',
                'options' => isset($c['options'])
                    ? array_map(fn ($o, $i) => ['valeur' => $o, 'libelle' => $c['libelles_options'][$i] ?? $o], $c['options'], array_keys($c['options']))
                    : null,
                'min' => $c['min'] ?? null,
                'max' => $c['max'] ?? null,
            ], fn ($v) => $v !== null), $l['champs']),
        ];
    }

    private static function texte(?string $valeur): ?string
    {
        $valeur = $valeur === null ? null : trim($valeur);

        return $valeur === '' ? null : $valeur;
    }
}
