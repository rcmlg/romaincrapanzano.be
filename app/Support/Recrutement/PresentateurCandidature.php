<?php

namespace App\Support\Recrutement;

use App\Http\Controllers\Admin\ReponseFormulaireController;
use App\Models\Candidature;
use App\Models\MessageCandidature;
use App\Models\Test;
use App\Support\Localisation;

class PresentateurCandidature
{
    public static function resume(Candidature $candidature): array
    {
        $offre = $candidature->offre;

        return [
            'id' => $candidature->id,
            'statut' => $candidature->statut->value,
            'offre' => [
                'titre' => $offre->tr('titre', $candidature->langue),
                'type' => $offre->type->value,
                'recruteur' => $offre->recruteur(),
                'url' => $offre->estVisible() ? Localisation::url('recrutement.offre', ['slug' => $offre->slug]) : null,
            ],
            'envoyee_le' => $candidature->created_at->toIso8601String(),
            'url' => Localisation::url('candidat.candidature', ['candidature' => $candidature->id]),
            'non_lus' => $candidature->messages->where('du_candidat', false)->whereNull('lu_le')->count(),
        ];
    }

    public static function tests(Candidature $candidature, bool $pourCandidat = true): array
    {
        return $candidature->offre->tests->map(function (Test $test) use ($candidature, $pourCandidat) {
            $tentatives = MoteurTest::tentatives($test, $candidature);
            $retenue = $tentatives->whereNotNull('rendue_le')->sortBy('id')->last();
            $enCours = $tentatives->firstWhere('rendue_le', null);

            return [
                'id' => $test->id,
                'titre' => $test->tr('titre', $pourCandidat ? $candidature->langue : 'fr'),
                'duree_minutes' => $test->duree_minutes,
                'seuil' => $test->seuil,
                'questions' => $test->nombreTire(),
                'essais_max' => $test->essais_max,
                'essais_utilises' => $tentatives->count(),
                'pourcentage' => $retenue?->pourcentage,
                'reussi' => $retenue?->estReussie($test->seuil),
                'en_cours' => $enCours ? ($pourCandidat ? Localisation::url('candidat.tentative', ['tentative' => $enCours->id]) : true) : null,
                'url' => $pourCandidat ? Localisation::url('candidat.test', ['candidature' => $candidature->id, 'test' => $test->id]) : null,
                'tentatives' => $pourCandidat ? [] : $tentatives->map(fn ($t) => [
                    'id' => $t->id,
                    'langue' => $t->langue,
                    'commencee_le' => $t->commencee_le->toIso8601String(),
                    'rendue_le' => $t->rendue_le?->toIso8601String(),
                    'automatique' => $t->automatique,
                    'bonnes' => $t->bonnes,
                    'total' => $t->total,
                    'pourcentage' => $t->pourcentage,
                ])->values()->all(),
            ];
        })->values()->all();
    }

    public static function messages(Candidature $candidature, bool $pourCandidat = true): array
    {
        return $candidature->messages->map(fn (MessageCandidature $m) => [
            'id' => $m->id,
            'du_candidat' => $m->du_candidat,
            'auteur' => $m->du_candidat ? $candidature->candidat->nom : ($pourCandidat ? $candidature->offre->recruteur() : ($m->auteur?->name ?? 'Recruteur')),
            'contenu' => $m->contenu,
            'envoye_le' => $m->created_at->toIso8601String(),
            'lu' => $m->lu_le !== null,
        ])->values()->all();
    }

    public static function reponses(Candidature $candidature): array
    {
        $formulaire = $candidature->reponse?->formulaire;

        return $formulaire
            ? array_values(array_filter(
                ReponseFormulaireController::lignes($formulaire, $candidature->reponse->donnees ?? [], $candidature->langue),
                fn ($l) => $l['type'] !== 'paragraphe',
            ))
            : [];
    }
}
