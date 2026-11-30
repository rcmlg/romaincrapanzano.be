<?php

namespace App\Services;

use App\Support\Localisation;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

class KitLogos
{
    public function generer(): int
    {
        $dossier = public_path(config('charte.dossier'));
        File::ensureDirectoryExists($dossier);

        $fichiers = [];

        foreach (array_column(config('charte.logos'), 'fichier') as $nom) {
            $fichiers["{$nom}.svg"] = $this->marquerSvg(File::get(public_path("brand/{$nom}.svg")));
            $fichiers["{$nom}.png"] = $this->marquerPng(File::get(public_path("brand/{$nom}.png")));
        }

        foreach ($fichiers as $nom => $contenu) {
            File::put("{$dossier}/{$nom}", $contenu);
        }

        $archive = new ZipArchive;

        if ($archive->open($dossier.'/'.config('charte.archive'), ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Impossible de créer l'archive des logos.");
        }

        foreach ($fichiers as $nom => $contenu) {
            $archive->addFromString(strtoupper(pathinfo($nom, PATHINFO_EXTENSION))."/{$nom}", $contenu);
        }

        foreach (Localisation::locales() as $locale) {
            $archive->addFromString(strtoupper($locale).'.txt', $this->conditions($locale));
        }

        $archive->close();

        return count($fichiers);
    }

    public function mention(): string
    {
        return 'Logos '.config('charte.titulaire').'. Utilisation soumise à conditions. Conditions of use apply: '.config('charte.page');
    }

    protected function marquerSvg(string $svg): string
    {
        $titulaire = htmlspecialchars(config('charte.titulaire'), ENT_XML1);
        $mention = htmlspecialchars($this->mention(), ENT_XML1);
        $page = htmlspecialchars(config('charte.page'), ENT_XML1);

        $metadonnees = '<metadata><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:dc="http://purl.org/dc/elements/1.1/">'
            ."<rdf:Description rdf:about=\"\"><dc:publisher>{$titulaire}</dc:publisher><dc:rights>{$mention}</dc:rights><dc:source>{$page}</dc:source></rdf:Description>"
            .'</rdf:RDF></metadata>';

        return (string) preg_replace_callback('/<svg\b[^>]*>/', fn ($m) => $m[0]."\n".$metadonnees, $svg, 1);
    }

    protected function marquerPng(string $png): string
    {
        $finEntete = 33;

        return substr($png, 0, $finEntete)
            .$this->blocTexte('Disclaimer', $this->mention())
            .$this->blocTexte('Source', config('charte.page'))
            .substr($png, $finEntete);
    }

    protected function blocTexte(string $cle, string $texte): string
    {
        $contenu = 'iTXt'.$cle."\0\0\0\0\0".$texte;

        return pack('N', strlen($contenu) - 4).$contenu.pack('N', crc32($contenu));
    }

    protected function conditions(string $locale): string
    {
        $t = trans('charte', [], $locale);
        $liste = fn (array $lignes) => implode("\r\n", array_map(fn ($l) => "- {$l}", $lignes));

        return "\xEF\xBB\xBF".implode("\r\n\r\n", [
            $t['titre'].' | '.config('charte.titulaire'),
            $this->mention(),
            implode("\r\n\r\n", $t['protection']['paragraphes']),
            $t['protection']['autorise_titre']."\r\n".$liste($t['protection']['autorise'])."\r\n\r\n".$t['protection']['condition'],
            $t['protection']['accord_titre']."\r\n".$liste($t['protection']['accord']),
            $t['protection']['autres']."\r\n".$t['protection']['loi'],
            config('charte.page'),
        ])."\r\n";
    }
}
