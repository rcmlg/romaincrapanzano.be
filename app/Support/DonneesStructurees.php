<?php

namespace App\Support;

use App\Models\Projet;

class DonneesStructurees
{
    public static function projet(Projet $projet): array
    {
        return array_filter([
            '@type' => 'CreativeWork',
            'name' => $projet->nom,
            'description' => $projet->accroche,
            'url' => PresentateurProjet::url($projet),
            'inLanguage' => app()->getLocale(),
            'dateCreated' => $projet->annee_debut ? (string) $projet->annee_debut : null,
            'datePublished' => $projet->publie_le?->toIso8601String(),
            'genre' => trans("site.secteurs.{$projet->secteur->value}"),
            'keywords' => $projet->technologies ? implode(', ', $projet->technologies) : null,
            'image' => $projet->urlImagePartage('og'),
            'sameAs' => $projet->lien,
            'creator' => ['@type' => 'Person', 'name' => config('app.name')],
        ]);
    }
}
