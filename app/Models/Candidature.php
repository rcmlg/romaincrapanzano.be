<?php

namespace App\Models;

use App\Enums\StatutCandidature;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Candidature extends Model
{
    protected $fillable = [
        'offre_id', 'candidat_id', 'reponse_id', 'langue', 'statut', 'assignee_a', 'score', 'details_score',
        'notes_internes', 'examinee_par', 'examinee_le', 'cloturee_le', 'messages_verrouilles_le', 'consentement_le',
    ];

    protected function casts(): array
    {
        return [
            'statut' => StatutCandidature::class,
            'score' => 'integer',
            'details_score' => 'array',
            'examinee_le' => 'datetime',
            'cloturee_le' => 'datetime',
            'messages_verrouilles_le' => 'datetime',
            'consentement_le' => 'datetime',
        ];
    }

    public function offre(): BelongsTo
    {
        return $this->belongsTo(Offre::class);
    }

    public function candidat(): BelongsTo
    {
        return $this->belongsTo(Candidat::class);
    }

    public function reponse(): BelongsTo
    {
        return $this->belongsTo(ReponseFormulaire::class, 'reponse_id');
    }

    public function tentatives(): HasMany
    {
        return $this->hasMany(TentativeTest::class)->orderBy('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(MessageCandidature::class)->orderBy('id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_a');
    }

    public function examineePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examinee_par');
    }

    public function estFinale(): bool
    {
        return $this->statut->estFinal();
    }

    public function peutEcrire(): bool
    {
        return ! $this->estFinale() && $this->messages_verrouilles_le === null;
    }

    public function supprimerAvecDonnees(): void
    {
        $reponse = $this->reponse;
        $this->delete();
        $reponse?->delete();
    }
}
