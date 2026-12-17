<?php

namespace App\Models;

use App\Enums\StatutReponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReponseFormulaire extends Model
{
    protected $table = 'reponses_formulaire';

    protected $fillable = ['formulaire_id', 'langue', 'donnees', 'statut', 'notes_internes', 'traite_par', 'traite_le'];

    protected function casts(): array
    {
        return [
            'donnees' => 'array',
            'statut' => StatutReponse::class,
            'traite_le' => 'datetime',
        ];
    }

    public function formulaire(): BelongsTo
    {
        return $this->belongsTo(Formulaire::class);
    }

    public function candidature(): HasOne
    {
        return $this->hasOne(Candidature::class, 'reponse_id');
    }

    public function traitePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traite_par');
    }
}
