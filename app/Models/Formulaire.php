<?php

namespace App\Models;

use App\Enums\StatutFormulaire;
use App\Support\Recrutement\SchemaFormulaire;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Formulaire extends Model
{
    protected $table = 'formulaires';

    protected $fillable = ['nom', 'slug', 'langue', 'description', 'statut', 'public', 'champs', 'traductions', 'reglages', 'auteur_id'];

    protected function casts(): array
    {
        return [
            'statut' => StatutFormulaire::class,
            'public' => 'boolean',
            'champs' => 'array',
            'traductions' => 'array',
            'reglages' => 'array',
        ];
    }

    public function reponses(): HasMany
    {
        return $this->hasMany(ReponseFormulaire::class);
    }

    public function offres(): HasMany
    {
        return $this->hasMany(Offre::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function reglage(string $cle): mixed
    {
        return ($this->reglages ?? [])[$cle] ?? SchemaFormulaire::reglagesParDefaut()[$cle] ?? null;
    }

    public function langues(): array
    {
        $traduites = array_keys(array_filter(
            $this->traductions ?? [],
            fn ($t) => filled($t['nom'] ?? null) || ! empty($t['champs']),
        ));

        return array_values(array_unique([$this->langue, ...$traduites]));
    }

    public function localise(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $tr = $locale === $this->langue ? [] : ($this->traductions[$locale] ?? []);
        $choisir = fn ($valeur, $base) => filled($valeur) ? $valeur : $base;

        return [
            'langue' => $tr ? $locale : $this->langue,
            'nom' => $choisir($tr['nom'] ?? null, $this->nom),
            'description' => $choisir($tr['description'] ?? null, $this->description),
            'libelle_bouton' => $choisir($tr['libelle_bouton'] ?? null, $this->reglage('libelle_bouton')),
            'message_succes' => $choisir($tr['message_succes'] ?? null, $this->reglage('message_succes')),
            'champs' => array_map(function (array $c) use ($tr, $choisir) {
                $t = $tr['champs'][$c['id']] ?? [];
                $c['libelle'] = $choisir($t['libelle'] ?? null, $c['libelle'] ?? '');
                $c['aide'] = $choisir($t['aide'] ?? null, $c['aide'] ?? null);
                $c['indication'] = $choisir($t['indication'] ?? null, $c['indication'] ?? null);

                if (isset($c['options'])) {
                    $c['libelles_options'] = array_map(fn ($o) => $choisir($t['options'][$o] ?? null, $o), $c['options']);
                }

                return $c;
            }, $this->champs ?? []),
        ];
    }

    public function champsSaisie(): array
    {
        return array_values(array_filter($this->champs ?? [], fn ($c) => SchemaFormulaire::estSaisie($c['type'] ?? '')));
    }

    public function champsSaisieLocalises(?string $locale = null): array
    {
        return array_values(array_filter($this->localise($locale)['champs'], fn ($c) => SchemaFormulaire::estSaisie($c['type'] ?? '')));
    }

    public function blocage(): ?string
    {
        if ($this->statut !== StatutFormulaire::Publie) {
            return 'ferme';
        }

        $fermeLe = $this->reglage('ferme_le');

        if ($fermeLe && now()->greaterThan($fermeLe)) {
            return 'ferme';
        }

        $max = (int) $this->reglage('max_reponses');

        if ($max > 0 && $this->reponses()->count() >= $max) {
            return 'complet';
        }

        return null;
    }
}
