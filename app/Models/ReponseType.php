<?php

namespace App\Models;

use App\Enums\StatutCandidature;
use App\Models\Concerns\ContenuTraduit;
use Illuminate\Database\Eloquent\Model;

class ReponseType extends Model
{
    use ContenuTraduit;

    protected $table = 'reponses_types';

    protected $fillable = ['statut', 'contenu', 'ordre', 'auteur_id'];

    protected function casts(): array
    {
        return [
            'statut' => StatutCandidature::class,
            'contenu' => 'array',
            'ordre' => 'integer',
        ];
    }
}
