<?php

namespace App\Support\Recrutement;

use App\Models\Offre;
use App\Support\HeureLocale;
use App\Support\Localisation;
use App\Support\PresentateurProjet;

class PresentateurOffre
{
    public static function carte(Offre $offre, ?string $locale = null): array
    {
        $langue = $offre->langueAffichee($locale);

        return [
            'id' => $offre->id,
            'slug' => $offre->slug,
            'url' => Localisation::url('recrutement.offre', ['slug' => $offre->slug], $locale),
            'langue' => $langue,
            'langues' => $offre->langues ?? [],
            'titre' => $offre->tr('titre', $langue),
            'resume' => $offre->tr('resume', $langue),
            'type' => $offre->type->value,
            'remunere' => $offre->type->estRemunere(),
            'mode' => $offre->mode->value,
            'recruteur' => $offre->recruteur(),
            'projet' => $offre->projet ? [
                'nom' => $offre->projet->nom,
                'url' => $offre->projet->estPublie() ? PresentateurProjet::url($offre->projet, $locale ?? app()->getLocale()) : null,
            ] : null,
            'lieu' => $offre->lieu,
            'teletravail' => $offre->teletravail->value,
            'temps' => $offre->temps->value,
            'heures_semaine' => $offre->heures_semaine,
            'salaire' => $offre->salaire_min || $offre->salaire_max ? [
                'min' => $offre->salaire_min,
                'max' => $offre->salaire_max,
                'periode' => $offre->salaire_periode?->value,
            ] : null,
            'ouvre_le' => $offre->ouvre_le?->toIso8601String(),
            'ferme_le' => $offre->ferme_le?->toIso8601String(),
            'places' => $offre->places,
            'places_restantes' => $offre->places ? max(0, $offre->places - $offre->placesPrises()) : null,
            'tests' => $offre->tests->count(),
            'blocage' => $offre->blocage(),
        ];
    }

    public static function complet(Offre $offre, ?string $locale = null): array
    {
        $carte = self::carte($offre, $locale);
        $langue = $carte['langue'];

        return [
            ...$carte,
            'description' => $offre->tr('description', $langue),
            'missions' => array_values(array_filter((array) $offre->tr('missions', $langue, []))),
            'profil' => array_values(array_filter((array) $offre->tr('profil', $langue, []))),
            'avantages' => array_values(array_filter((array) $offre->tr('avantages', $langue, []))),
            'publiee_le' => $offre->publieeLe()->toIso8601String(),
        ];
    }

    public static function donneesStructurees(Offre $offre): array
    {
        $langue = $offre->langueAffichee();
        $type = match ($offre->type->value) {
            'cdi' => 'FULL_TIME',
            'cdd' => 'TEMPORARY',
            'stage' => 'INTERN',
            'benevolat' => 'VOLUNTEER',
            'freelance' => 'CONTRACTOR',
            default => 'PART_TIME',
        };

        $donnees = [
            '@type' => 'JobPosting',
            'title' => $offre->tr('titre', $langue),
            'description' => nl2br(e((string) $offre->tr('description', $langue))),
            'datePosted' => HeureLocale::locale($offre->publieeLe())->toDateString(),
            'employmentType' => $type,
            'hiringOrganization' => ['@type' => 'Organization', 'name' => $offre->recruteur()],
        ];

        if ($offre->ferme_le) {
            $donnees['validThrough'] = $offre->ferme_le->toIso8601String();
        }

        if ($offre->teletravail->value === 'distance') {
            $donnees['jobLocationType'] = 'TELECOMMUTE';
        } elseif ($offre->lieu) {
            $donnees['jobLocation'] = ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $offre->lieu]];
        }

        if ($offre->salaire_min || $offre->salaire_max) {
            $donnees['baseSalary'] = [
                '@type' => 'MonetaryAmount',
                'currency' => 'EUR',
                'value' => array_filter([
                    '@type' => 'QuantitativeValue',
                    'minValue' => $offre->salaire_min,
                    'maxValue' => $offre->salaire_max,
                    'unitText' => match ($offre->salaire_periode?->value) {
                        'heure' => 'HOUR',
                        'jour' => 'DAY',
                        'mois' => 'MONTH',
                        'an' => 'YEAR',
                        default => null,
                    },
                ]),
            ];
        }

        return $donnees;
    }
}
