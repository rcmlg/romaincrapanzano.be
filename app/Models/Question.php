<?php

namespace App\Models;

use App\Models\Concerns\ContenuTraduit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Question extends Model
{
    use ContenuTraduit;

    protected $fillable = ['banque_id', 'contenu', 'bonne_reponse', 'image', 'ordre'];

    protected $hidden = ['bonne_reponse'];

    protected function casts(): array
    {
        return [
            'contenu' => 'array',
            'bonne_reponse' => 'integer',
            'ordre' => 'integer',
        ];
    }

    public function banque(): BelongsTo
    {
        return $this->belongsTo(BanqueQuestions::class, 'banque_id');
    }

    public function urlImage(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
