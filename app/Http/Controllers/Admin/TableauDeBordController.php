<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Statut;
use App\Http\Controllers\Controller;
use App\Models\Projet;
use Inertia\Inertia;
use Inertia\Response;

class TableauDeBordController extends Controller
{
    public function __invoke(): Response
    {
        $tous = Projet::query()->latest('updated_at')->get();
        $resumer = fn ($projets) => $projets->toBase()->map(fn (Projet $p) => ProjetController::resume($p))->values();

        $publies = $tous->where('statut', Statut::Publie);
        $brouillons = $tous->where('statut', Statut::Brouillon);

        return Inertia::render('admin/TableauDeBord', [
            'stats' => [
                'publies' => $publies->count(),
                'brouillons' => $brouillons->count(),
                'a_confirmer' => $tous->filter(fn (Projet $p) => filled($p->notes_internes))->count(),
                'a_traduire' => $tous->filter(fn (Projet $p) => $p->languesIncompletes() !== [])->count(),
            ],
            'brouillons' => $resumer($brouillons),
            'publies' => $resumer($publies->take(8)),
        ]);
    }
}
