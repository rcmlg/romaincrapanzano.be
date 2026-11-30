<?php

namespace Database\Seeders;

use App\Enums\Statut;
use App\Models\Projet;
use Illuminate\Database\Seeder;

class ProjetsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DonneesProjets::liste() as $i => $donnees) {
            Projet::firstOrCreate(
                ['nom' => $donnees['nom']],
                [...$donnees, 'ordre' => ($i + 1) * 10, 'statut' => Statut::Brouillon],
            );
        }
    }
}
