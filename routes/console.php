<?php

use App\Models\Projet;
use App\Models\User;
use App\Services\ImagesPartage;
use App\Services\KitLogos;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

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

Artisan::command('admin:creer', function () {
    $validation = Validator::make([
        'name' => $this->ask('Nom'),
        'email' => $this->ask('Adresse e-mail'),
        'password' => $this->secret('Mot de passe'),
        'password_confirmation' => $this->secret('Confirme le mot de passe'),
    ], [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users'],
        'password' => ['required', 'confirmed', Password::defaults()],
    ]);

    if ($validation->fails()) {
        foreach ($validation->errors()->all() as $erreur) {
            $this->error($erreur);
        }

        return 1;
    }

    $donnees = $validation->validated();

    $admin = new User;
    $admin->forceFill([
        'name' => $donnees['name'],
        'email' => $donnees['email'],
        'password' => Hash::make($donnees['password']),
        'email_verified_at' => now(),
    ])->save();
    $admin->assignRole('admin');

    $this->info('Compte admin créé.');

    return 0;
})->purpose('Crée un compte admin en demandant son mot de passe');

Artisan::command('charte:kit', function (KitLogos $kit) {
    $this->info("Kit créé : {$kit->generer()} fichiers et une archive ZIP.");
})->purpose('Crée les logos à télécharger, avec leur mention de droits');
