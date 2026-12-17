<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Statut;
use App\Enums\StatutCandidature;
use App\Enums\StatutOffre;
use App\Http\Controllers\Controller;
use App\Models\Candidature;
use App\Models\MessageCandidature;
use App\Models\Offre;
use App\Models\Projet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TableauDeBordController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('admin/TableauDeBord', [
            ...(Gate::allows('projets.voir') ? $this->projets() : ['stats' => null, 'brouillons' => [], 'publies' => []]),
            'recrutement' => Gate::allows('recrutement.voir') ? $this->recrutement($request) : null,
        ]);
    }

    protected function projets(): array
    {
        $tous = Projet::query()->latest('updated_at')->get();
        $resumer = fn ($projets) => $projets->toBase()->map(fn (Projet $p) => ProjetController::resume($p))->values();

        $publies = $tous->where('statut', Statut::Publie);
        $brouillons = $tous->where('statut', Statut::Brouillon);

        return [
            'stats' => [
                'publies' => $publies->count(),
                'brouillons' => $brouillons->count(),
                'a_confirmer' => $tous->filter(fn (Projet $p) => filled($p->notes_internes))->count(),
                'a_traduire' => $tous->filter(fn (Projet $p) => $p->languesIncompletes() !== [])->count(),
            ],
            'brouillons' => $resumer($brouillons),
            'publies' => $resumer($publies->take(8)),
        ];
    }

    protected function recrutement(Request $request): array
    {
        $ouvertes = [StatutCandidature::Envoyee, StatutCandidature::Examen];

        return [
            'a_examiner' => Candidature::whereIn('statut', $ouvertes)->count(),
            'miennes' => Candidature::whereIn('statut', $ouvertes)->where('assignee_a', $request->user()->id)->count(),
            'non_lus' => MessageCandidature::where('du_candidat', true)->whereNull('lu_le')->count(),
            'offres_ouvertes' => Offre::where('statut', StatutOffre::Ouverte)->count(),
        ];
    }
}
