<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TentativeTest extends Model
{
    protected $table = 'tentatives_test';

    protected $fillable = ['test_id', 'candidature_id', 'langue', 'questions', 'reponses', 'commencee_le', 'expire_le', 'rendue_le', 'automatique', 'bonnes', 'total', 'pourcentage'];

    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'reponses' => 'array',
            'commencee_le' => 'datetime',
            'expire_le' => 'datetime',
            'rendue_le' => 'datetime',
            'automatique' => 'boolean',
            'bonnes' => 'integer',
            'total' => 'integer',
            'pourcentage' => 'integer',
        ];
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }

    public function candidature(): BelongsTo
    {
        return $this->belongsTo(Candidature::class);
    }

    public function estExpiree(): bool
    {
        return $this->expire_le !== null && now()->greaterThanOrEqualTo($this->expire_le);
    }

    public function estOuverte(): bool
    {
        return $this->rendue_le === null && ! $this->estExpiree();
    }

    public function estReussie(int $seuil): bool
    {
        return $this->rendue_le !== null && (int) $this->pourcentage >= $seuil;
    }
}
