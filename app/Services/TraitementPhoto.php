<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class TraitementPhoto
{
    public const COTE_MAX = 2000;

    public const QUALITE = 80;

    public function enregistrer(UploadedFile $fichier, string $dossier): array
    {
        $image = ImageManager::usingDriver(Driver::class)
            ->decodePath($fichier->getRealPath())
            ->orient()
            ->scaleDown(self::COTE_MAX, self::COTE_MAX);

        $chemin = trim($dossier, '/').'/'.Str::lower((string) Str::ulid()).'.webp';

        Storage::disk('public')->put(
            $chemin,
            (string) $image->encode(new WebpEncoder(quality: self::QUALITE)),
        );

        return [
            'chemin' => $chemin,
            'largeur' => $image->width(),
            'hauteur' => $image->height(),
        ];
    }
}
