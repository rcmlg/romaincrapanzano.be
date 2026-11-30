<?php

namespace App\Support;

use App\Models\Photo;
use App\Models\Projet;
use Illuminate\Support\Collection;

class PresentateurProjet
{
    public static function carte(Projet $projet): array
    {
        return [
            'slug' => $projet->getTranslation('slug', app()->getLocale()),
            'nom' => $projet->nom,
            'client' => $projet->client,
            'categorie' => $projet->categorie->value,
            'secteur' => $projet->secteur->value,
            'avancement' => $projet->avancement,
            'etat' => $projet->etat->value,
            'accroche' => (string) $projet->accroche,
            'annee_debut' => $projet->annee_debut,
            'annee_fin' => $projet->annee_fin,
            'brouillon' => ! $projet->estPublie(),
            'photos' => $projet->photos->isNotEmpty()
                ? $projet->photos->map(fn (Photo $p) => ['src' => $p->url(), 'alt' => $p->alt ?: $projet->nom])->values()->all()
                : [self::remplacement($projet)],
            'url' => self::url($projet),
        ];
    }

    public static function complet(Projet $projet): array
    {
        return self::carte($projet) + [
            'description' => self::paragraphes((string) $projet->description),
            'role' => $projet->role ?: null,
            'technologies' => $projet->technologies ?? [],
            'lien' => $projet->lien,
        ];
    }

    public static function cartes(iterable $projets): Collection
    {
        return collect($projets)->map(fn (Projet $p) => self::carte($p))->values();
    }

    public static function url(Projet $projet, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return Localisation::url('projets.show', ['slug' => $projet->getTranslation('slug', $locale)], $locale);
    }

    public static function alternates(Projet $projet): array
    {
        return collect(Localisation::locales())
            ->mapWithKeys(fn ($l) => [$l => self::url($projet, $l)])
            ->all();
    }

    public static function paragraphes(string $texte): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $texte) ?: [])));
    }

    protected static function remplacement(Projet $projet): array
    {
        return [
            'icone' => $projet->secteur->icone(),
            'teinte' => ['jaune', 'ink', 'rouge', 'gris'][$projet->id % 4],
        ];
    }
}
