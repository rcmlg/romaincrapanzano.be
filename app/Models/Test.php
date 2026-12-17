<?php

namespace App\Models;

use App\Models\Concerns\ContenuTraduit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Test extends Model
{
    use ContenuTraduit;

    protected $fillable = ['slug', 'contenu', 'langues', 'duree_minutes', 'essais_max', 'seuil', 'nombre_questions', 'melanger', 'auteur_id'];

    protected function casts(): array
    {
        return [
            'contenu' => 'array',
            'langues' => 'array',
            'duree_minutes' => 'integer',
            'essais_max' => 'integer',
            'seuil' => 'integer',
            'nombre_questions' => 'integer',
            'melanger' => 'boolean',
        ];
    }

    public function banques(): BelongsToMany
    {
        return $this->belongsToMany(BanqueQuestions::class, 'banque_test', 'test_id', 'banque_id');
    }

    public function offres(): BelongsToMany
    {
        return $this->belongsToMany(Offre::class, 'offre_test');
    }

    public function tentatives(): HasMany
    {
        return $this->hasMany(TentativeTest::class);
    }

    public function questionsDisponibles(): Builder
    {
        return Question::query()->whereIn('banque_id', $this->banques()->pluck('banques_questions.id'));
    }

    public function nombreTire(): int
    {
        $disponibles = $this->questionsDisponibles()->count();

        return $this->nombre_questions ? min($this->nombre_questions, $disponibles) : $disponibles;
    }
}
