<?php

namespace App\Support;

use Illuminate\Http\Request;

class Seo
{
    public ?string $titre = null;

    public ?string $description = null;

    public ?string $image = null;

    public string $type = 'website';

    public ?array $alternates = null;

    public array $jsonLd = [];

    public bool $indexable = true;

    public function indexer(bool $indexable): static
    {
        $this->indexable = $indexable;

        return $this;
    }

    public function titre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function description(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function image(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function alternates(array $alternates): static
    {
        $this->alternates = $alternates;

        return $this;
    }

    public function jsonLd(array $donnees): static
    {
        $this->jsonLd[] = ['@context' => 'https://schema.org'] + $donnees;

        return $this;
    }

    public function urlsParLangue(Request $request): array
    {
        return $this->alternates ?? Localisation::alternates($request);
    }

    public function versTableau(Request $request): array
    {
        $alternates = $this->urlsParLangue($request);
        $locale = app()->getLocale();
        $nomSite = config('app.name');

        return [
            'titre' => $this->titre ? "{$this->titre} · {$nomSite}" : $nomSite,
            'description' => $this->description ?? trans('site.meta.description'),
            'canonical' => $alternates[$locale] ?? $request->url(),
            'alternates' => $alternates,
            'x_default' => $alternates[config('app.fallback_locale')] ?? null,
            'image' => $this->image ?? asset('brand/logo-vertical.png'),
            'type' => $this->type,
            'locale' => str_replace('-', '_', config("site.locales.{$locale}.intl", $locale)),
            'json_ld' => $this->jsonLd,
            'robots' => $this->indexable ? null : 'noindex, nofollow',
        ];
    }
}
