<?php

namespace App\Models;

use App\Enums\ModeOffre;
use App\Enums\PeriodeSalaire;
use App\Enums\StatutCandidature;
use App\Enums\StatutOffre;
use App\Enums\Teletravail;
use App\Enums\Temps;
use App\Enums\TypeOffre;
use App\Models\Concerns\ContenuTraduit;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Offre extends Model
{
    use ContenuTraduit;

    public const CHAMPS_OBLIGATOIRES = ['titre', 'resume', 'description'];

    protected $fillable = [
        'slug', 'mode', 'statut', 'type', 'projet_id', 'employeur', 'lieu', 'teletravail', 'temps', 'heures_semaine',
        'salaire_min', 'salaire_max', 'salaire_periode', 'langues', 'contenu', 'formulaire_id', 'places',
        'ouvre_le', 'ferme_le', 'score_min', 'auteur_id',
    ];

    protected function casts(): array
    {
        return [
            'mode' => ModeOffre::class,
            'statut' => StatutOffre::class,
            'type' => TypeOffre::class,
            'teletravail' => Teletravail::class,
            'temps' => Temps::class,
            'salaire_periode' => PeriodeSalaire::class,
            'salaire_min' => 'float',
            'salaire_max' => 'float',
            'heures_semaine' => 'integer',
            'langues' => 'array',
            'contenu' => 'array',
            'places' => 'integer',
            'ouvre_le' => 'datetime',
            'ferme_le' => 'datetime',
            'score_min' => 'integer',
        ];
    }

    public function projet(): BelongsTo
    {
        return $this->belongsTo(Projet::class);
    }

    public function formulaire(): BelongsTo
    {
        return $this->belongsTo(Formulaire::class);
    }

    public function tests(): BelongsToMany
    {
        return $this->belongsToMany(Test::class, 'offre_test')->withPivot('ordre')->orderByPivot('ordre');
    }

    public function candidatures(): HasMany
    {
        return $this->hasMany(Candidature::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function scopeVisibles(Builder $query): void
    {
        $query->where('statut', StatutOffre::Ouverte);
    }

    public function scopeAnnoncees(Builder $query): void
    {
        $query->visibles()->where(fn (Builder $q) => $q->whereNull('ferme_le')->orWhere('ferme_le', '>', now()));
    }

    public function estVisible(): bool
    {
        return $this->statut === StatutOffre::Ouverte;
    }

    public function programmeeLe(): ?string
    {
        return $this->statut === StatutOffre::Ouverte && $this->ouvre_le?->isFuture() ? $this->ouvre_le->toIso8601String() : null;
    }

    public function publieeLe(): CarbonInterface
    {
        return $this->ouvre_le?->isPast() ? $this->ouvre_le : $this->created_at;
    }

    public function placesPrises(): int
    {
        return $this->candidatures()->where('statut', StatutCandidature::Acceptee)->count();
    }

    public function blocage(): ?string
    {
        if (! $this->estVisible()) {
            return 'fermee';
        }

        if ($this->ferme_le && $this->ferme_le->isPast()) {
            return 'fermee';
        }

        if ($this->ouvre_le?->isFuture()) {
            return 'bientot';
        }

        if ($this->places && $this->placesPrises() >= $this->places) {
            return 'complete';
        }

        return null;
    }

    public function languesIncompletes(): array
    {
        return array_values(array_filter(
            $this->langues ?? [],
            fn ($l) => collect(self::CHAMPS_OBLIGATOIRES)->contains(fn ($c) => blank($this->contenuPour($l)[$c] ?? null)),
        ));
    }

    public function langueAffichee(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $langues = $this->langues ?: ['fr'];

        return in_array($locale, $langues, true) ? $locale : $langues[0];
    }

    public function recruteur(): string
    {
        return $this->employeur ?: ($this->projet?->nom ?? 'Crapanzano Martin');
    }
}
