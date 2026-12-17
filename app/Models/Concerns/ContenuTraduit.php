<?php

namespace App\Models\Concerns;

trait ContenuTraduit
{
    public function tr(string $cle, ?string $locale = null, mixed $defaut = null): mixed
    {
        $contenu = $this->contenu ?? [];
        $locale ??= app()->getLocale();

        foreach ([$locale, ...$this->languesDuContenu()] as $l) {
            $valeur = $contenu[$l][$cle] ?? null;

            if (filled($valeur)) {
                return $valeur;
            }
        }

        return $defaut;
    }

    public function languesDuContenu(): array
    {
        $langues = $this->langues ?? array_keys($this->contenu ?? []);

        return array_values(array_unique([...$langues, ...array_keys($this->contenu ?? [])]));
    }

    public function contenuPour(string $locale): array
    {
        return ($this->contenu ?? [])[$locale] ?? [];
    }
}
