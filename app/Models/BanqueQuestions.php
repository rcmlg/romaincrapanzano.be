<?php

namespace App\Models;

use App\Models\Concerns\ContenuTraduit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BanqueQuestions extends Model
{
    use ContenuTraduit;

    protected $table = 'banques_questions';

    protected $fillable = ['slug', 'contenu', 'auteur_id'];

    protected function casts(): array
    {
        return ['contenu' => 'array'];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'banque_id')->orderBy('ordre')->orderBy('id');
    }

    public function tests(): BelongsToMany
    {
        return $this->belongsToMany(Test::class, 'banque_test', 'banque_id', 'test_id');
    }
}
