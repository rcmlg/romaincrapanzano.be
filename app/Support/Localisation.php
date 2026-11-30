<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class Localisation
{
    public static function locales(): array
    {
        return array_keys(config('site.locales'));
    }

    public static function url(string $nom, array $parametres = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return route("{$locale}.{$nom}", $parametres);
    }

    public static function traduire(array|string|null $valeur, ?string $locale = null): mixed
    {
        if (! is_array($valeur)) {
            return $valeur;
        }

        $locale ??= app()->getLocale();

        return $valeur[$locale] ?? $valeur[config('app.fallback_locale')] ?? null;
    }

    public static function alternates(Request $request): array
    {
        $route = $request->route();
        $nom = $route?->getName();
        $locales = self::locales();

        if (! $nom || ! preg_match('/^('.implode('|', $locales).')\.(.+)$/', $nom, $m)) {
            return collect($locales)->mapWithKeys(fn ($l) => [$l => self::url('accueil', [], $l)])->all();
        }

        return collect($locales)
            ->mapWithKeys(fn ($l) => [
                $l => Route::has("{$l}.{$m[2]}")
                    ? route("{$l}.{$m[2]}", $route->parameters())
                    : self::url('accueil', [], $l),
            ])
            ->all();
    }
}
