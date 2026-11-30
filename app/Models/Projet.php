<?php

namespace App\Models;

use App\Enums\Categorie;
use App\Enums\Etat;
use App\Enums\Secteur;
use App\Enums\Statut;
use App\Support\Localisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Projet extends Model
{
    use HasTranslations;

    protected $fillable = [
        'auteur_id', 'nom', 'client', 'categorie', 'secteur', 'avancement', 'etat',
        'slug', 'accroche', 'description', 'role', 'technologies',
        'annee_debut', 'annee_fin', 'lien', 'mis_en_avant', 'ordre', 'notes_internes',
        'statut', 'publie_le', 'images_generees_le',
    ];

    public array $translatable = ['slug', 'accroche', 'description', 'role'];

    public const CHAMPS_OBLIGATOIRES = ['accroche', 'description'];

    protected $attributes = ['etat' => 'actif'];

    protected function casts(): array
    {
        return [
            'categorie' => Categorie::class,
            'secteur' => Secteur::class,
            'etat' => Etat::class,
            'statut' => Statut::class,
            'avancement' => 'integer',
            'technologies' => 'array',
            'annee_debut' => 'integer',
            'annee_fin' => 'integer',
            'mis_en_avant' => 'boolean',
            'ordre' => 'integer',
            'publie_le' => 'datetime',
            'images_generees_le' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (Projet $projet) => $projet->completerSlugs());
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->orderBy('ordre');
    }

    public function scopePublies(Builder $query): void
    {
        $query->where('statut', Statut::Publie)->where('publie_le', '<=', now());
    }

    public function scopeOrdonnes(Builder $query): void
    {
        $query->orderBy('ordre')->orderByDesc('annee_debut')->orderBy('id');
    }

    public function scopeParSlug(Builder $query, string $slug, ?string $locale = null): void
    {
        $query->where('slug->'.($locale ?? app()->getLocale()), $slug);
    }

    public function estPublie(): bool
    {
        return $this->statut === Statut::Publie && (bool) $this->publie_le?->isPast();
    }

    public function cheminImagePartage(string $format, ?string $locale = null): string
    {
        return "partage/{$this->id}/".($locale ?? app()->getLocale())."-{$format}.png";
    }

    public function urlImagePartage(string $format, ?string $locale = null): ?string
    {
        return $this->images_generees_le
            ? asset('storage/'.$this->cheminImagePartage($format, $locale)).'?v='.$this->images_generees_le->timestamp
            : null;
    }

    public function languesIncompletes(): array
    {
        return array_values(array_filter(
            Localisation::locales(),
            fn ($l) => collect(self::CHAMPS_OBLIGATOIRES)
                ->contains(fn ($champ) => blank($this->getTranslation($champ, $l, false))),
        ));
    }

    public function completerSlugs(): void
    {
        foreach (Localisation::locales() as $locale) {
            if (filled($this->getTranslation('slug', $locale, false))) {
                continue;
            }

            $base = Str::slug($this->nom) ?: 'projet';
            $slug = $base;

            for ($i = 2; static::query()->parSlug($slug, $locale)->whereKeyNot($this->getKey())->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }

            $this->setTranslation('slug', $locale, $slug);
        }
    }
}
