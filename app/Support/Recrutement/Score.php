<?php

namespace App\Support\Recrutement;

use App\Models\Candidature;
use App\Models\Test;

class Score
{
    public const POIDS = ['tests' => 70, 'formulaire' => 30];

    public static function recalculer(Candidature $candidature): Candidature
    {
        $candidature->loadMissing(['offre.tests', 'reponse.formulaire']);
        $parties = self::parties($candidature);
        $poids = array_sum(array_column($parties, 'poids'));

        $candidature->forceFill([
            'score' => $poids ? (int) round(array_sum(array_map(fn ($p) => $p['valeur'] * $p['poids'], $parties)) / $poids) : null,
            'details_score' => array_values($parties),
        ])->saveQuietly();

        return $candidature;
    }

    public static function parties(Candidature $candidature): array
    {
        $parties = [];
        $tests = $candidature->offre->tests;

        if ($tests->isNotEmpty()) {
            $resultats = $tests->map(function (Test $test) use ($candidature) {
                $retenue = MoteurTest::retenue($test, $candidature);

                return [
                    'test' => $test->tr('titre', 'fr'),
                    'pourcentage' => $retenue?->pourcentage ?? 0,
                    'passe' => (bool) $retenue,
                    'reussi' => $retenue?->estReussie($test->seuil) ?? false,
                ];
            });

            $parties['tests'] = self::partie('tests', (int) round($resultats->avg('pourcentage')), ['tests' => $resultats->values()->all()]);
        }

        $formulaire = $candidature->reponse?->formulaire;

        if ($formulaire && $formulaire->champsSaisie()) {
            $champs = collect($formulaire->champsSaisie());
            $donnees = $candidature->reponse->donnees ?? [];
            $remplis = $champs->filter(fn ($c) => ! in_array($donnees[$c['id']] ?? null, [null, '', [], false], true))->count();
            $completude = $remplis / $champs->count();
            $zones = $champs->where('type', 'zone');
            $profondeur = $zones->isEmpty()
                ? $completude
                : $zones->avg(fn ($c) => min(1, mb_strlen((string) ($donnees[$c['id']] ?? '')) / 300));

            $parties['formulaire'] = self::partie('formulaire', (int) round(($completude * 0.6 + $profondeur * 0.4) * 100), [
                'remplis' => $remplis,
                'champs' => $champs->count(),
            ]);
        }

        return $parties;
    }

    private static function partie(string $cle, int $valeur, array $details = []): array
    {
        return ['cle' => $cle, 'poids' => self::POIDS[$cle], 'valeur' => max(0, min(100, $valeur)), 'details' => $details];
    }
}
