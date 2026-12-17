<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Candidat;
use App\Models\Candidature;
use App\Support\Localisation;
use App\Support\Recrutement\AccesCandidat;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

trait ExigeCandidat
{
    protected function candidat(Request $request): Candidat
    {
        return AccesCandidat::actuel($request)
            ?? throw new HttpResponseException(redirect(Localisation::url('candidat.dossier')));
    }

    protected function candidatureDe(Request $request, int $id): Candidature
    {
        return $this->candidat($request)->candidatures()
            ->with(['offre.tests', 'offre.projet', 'messages', 'reponse.formulaire', 'candidat'])
            ->findOrFail($id);
    }
}
