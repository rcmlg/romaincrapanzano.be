<?php

namespace App\Services;

use App\Enums\Etat;
use App\Models\Projet;
use App\Support\Localisation;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

class ImagesPartage
{
    public function generer(Projet $projet): void
    {
        $projet->loadMissing('photos');
        $localeInitiale = app()->getLocale();

        try {
            foreach (Localisation::locales() as $locale) {
                app()->setLocale($locale);

                foreach (config('partage.formats') as $format => [$largeur, $hauteur]) {
                    $chemin = $projet->cheminImagePartage($format, $locale);
                    Storage::disk('public')->makeDirectory(dirname($chemin));

                    $this->navigateur(view('partage.image', $this->donnees($projet, $format, $largeur, $hauteur))->render())
                        ->windowSize($largeur, $hauteur)
                        ->save(Storage::disk('public')->path($chemin));
                }
            }
        } finally {
            app()->setLocale($localeInitiale);
        }

        $projet->forceFill(['images_generees_le' => now()])->saveQuietly();
    }

    protected function donnees(Projet $projet, string $format, int $largeur, int $hauteur): array
    {
        $photo = $projet->photos->first();

        return [
            'format' => $format,
            'largeur' => $largeur,
            'hauteur' => $hauteur,
            'nom' => $projet->nom,
            'surtitre' => trans("site.categories.{$projet->categorie->value}").' · '.trans("site.secteurs.{$projet->secteur->value}"),
            'accroche' => $projet->accroche,
            'avancement' => $projet->avancement,
            'etat' => $projet->etat === Etat::Actif ? null : trans("site.etats.{$projet->etat->value}"),
            'niveau' => Localisation::traduire(config("avancement.niveaux.{$projet->avancement}.libelle")),
            'photo' => $photo ? $this->dataUri(Storage::disk('public')->path($photo->chemin), 'image/webp') : null,
            'logo' => $this->dataUri(public_path('brand/logo-horizontal.svg'), 'image/svg+xml'),
            'domaine' => parse_url((string) config('app.url'), PHP_URL_HOST),
        ];
    }

    protected function navigateur(string $html): Browsershot
    {
        $b = Browsershot::html($html)
            ->setNodeModulePath(base_path('node_modules'))
            ->deviceScaleFactor(1)
            ->timeout(60);

        if ($chemin = config('partage.chrome_path')) {
            $b->setChromePath($chemin);
        }

        if ($node = config('partage.node_binary')) {
            $b->setNodeBinary($node);
        }

        if (config('partage.no_sandbox')) {
            $b->noSandbox();
        }

        return $b;
    }

    protected function dataUri(string $chemin, string $type): ?string
    {
        return is_file($chemin) ? "data:{$type};base64,".base64_encode((string) file_get_contents($chemin)) : null;
    }
}
