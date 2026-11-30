<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

class Photo extends Model
{
    use HasTranslations;

    protected $fillable = ['projet_id', 'chemin', 'largeur', 'hauteur', 'alt', 'ordre'];

    public array $translatable = ['alt'];

    protected static function booted(): void
    {
        static::deleted(fn (Photo $photo) => Storage::disk('public')->delete($photo->chemin));
    }

    public function url(): string
    {
        return asset('storage/'.$this->chemin);
    }

    public function projet(): BelongsTo
    {
        return $this->belongsTo(Projet::class);
    }
}
