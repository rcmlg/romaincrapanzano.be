<?php

use App\Models\Candidat;
use App\Models\Candidature;
use App\Models\ConnexionCandidat;
use App\Models\Projet;
use App\Models\ReponseFormulaire;
use App\Services\ImagesPartage;
use App\Services\KitLogos;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

Artisan::command('projets:images {id? : ID du projet (tous les projets publiés si vide)}', function (ImagesPartage $images) {
    $projets = $this->argument('id')
        ? Projet::whereKey($this->argument('id'))->get()
        : Projet::publies()->get();

    $this->withProgressBar($projets, fn (Projet $p) => $images->generer($p));
    $this->newLine();
    $this->info("Images de partage générées pour {$projets->count()} projet(s).");
})->purpose('Génère les images de partage (Open Graph + story) des projets');

Artisan::command('routes:generer {--path=} {--skip-actions} {--skip-routes} {--skip-database} {--with-form}', function () {
    $options = collect($this->options())
        ->only(['path', 'skip-actions', 'skip-routes', 'skip-database', 'with-form'])
        ->filter()
        ->mapWithKeys(fn ($valeur, $nom) => ["--{$nom}" => $valeur])
        ->all();

    if ($code = $this->call('wayfinder:generate', $options)) {
        return $code;
    }

    $base = $this->option('path') ?: resource_path('js');

    foreach (['actions', 'routes', 'wayfinder'] as $dossier) {
        if (! File::isDirectory("{$base}/{$dossier}")) {
            continue;
        }

        foreach (File::allFiles("{$base}/{$dossier}") as $fichier) {
            $contenu = $fichier->getContents();
            $propre = preg_replace('~^[ \t]*/\*\*.*?\*/[ \t]*\R~ms', '', $contenu);

            if ($propre !== null && $propre !== $contenu) {
                File::put($fichier->getPathname(), $propre);
            }
        }
    }

    return 0;
})->purpose('Génère les routes Wayfinder sans commentaires');

Artisan::command('charte:kit', function (KitLogos $kit) {
    $this->info("Kit créé : {$kit->generer()} fichiers et une archive ZIP.");
})->purpose('Crée les logos à télécharger, avec leur mention de droits');

Artisan::command('recrutement:purger', function () {
    $limite = now()->subMonths((int) config('site.candidat.conservation_mois'));

    $cloturees = Candidature::query()->with('reponse')->where('cloturee_le', '<=', $limite)->get();
    $cloturees->each->supprimerAvecDonnees();

    $oubliees = Candidature::query()
        ->with(['reponse', 'offre'])
        ->whereNull('cloturee_le')
        ->where('updated_at', '<=', $limite)
        ->get()
        ->filter(fn (Candidature $c) => ! in_array($c->offre->blocage(), [null, 'bientot'], true));
    $oubliees->each->supprimerAvecDonnees();

    $candidats = Candidat::query()->whereDoesntHave('candidatures')->where('created_at', '<=', now()->subDay())->delete();
    $reponses = ReponseFormulaire::query()->whereDoesntHave('candidature')->where('created_at', '<=', $limite)->delete();
    ConnexionCandidat::query()->where('expire_le', '<=', now())->delete();

    $this->info("Supprimé : {$cloturees->count()} candidatures clôturées, {$oubliees->count()} sans suite, {$candidats} candidats sans dossier, {$reponses} réponses de formulaire.");
})->purpose('Efface les données de recrutement plus vieilles que la durée de conservation');

Schedule::command('recrutement:purger')->dailyAt('03:30')->timezone(config('site.fuseau'));
