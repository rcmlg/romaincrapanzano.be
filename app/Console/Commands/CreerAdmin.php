<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreerAdmin extends Command
{
    private const ESSAIS = 5;

    protected $signature = 'admin:creer';

    protected $description = 'Crée un compte admin en demandant son mot de passe';

    public function handle(): int
    {
        $nom = $this->demander('name', 'Nom', ['required', 'string', 'max:255']);
        $email = $nom === null ? null : $this->demander('email', 'Adresse e-mail', ['required', 'email', 'max:255', 'unique:users']);
        $motDePasse = $email === null ? null : $this->demanderMotDePasse();

        if ($motDePasse === null) {
            $this->error("Aucun compte n'a été créé. Relance la commande pour réessayer.");

            return self::FAILURE;
        }

        $admin = new User;
        $admin->forceFill([
            'name' => $nom,
            'email' => $email,
            'password' => Hash::make($motDePasse),
            'email_verified_at' => now(),
        ])->save();
        $admin->assignRole('admin');

        $this->info("Compte admin créé. Connecte-toi avec l'adresse {$email}.");

        return self::SUCCESS;
    }

    private function demander(string $champ, string $question, array $regles): ?string
    {
        for ($essai = 0; $essai < self::ESSAIS; $essai++) {
            $valeur = trim((string) preg_replace('/[\p{Cc}\p{Cf}]/u', '', (string) $this->ask($question)));

            if ($this->verifier([$champ => $valeur], [$champ => $regles])) {
                return $valeur;
            }
        }

        return null;
    }

    private function demanderMotDePasse(): ?string
    {
        $this->line('Mot de passe : 12 caractères minimum, avec une majuscule, une minuscule, un chiffre et un symbole.');
        $this->line("Pour le symbole, préfère ! ? - ou _ : AltGr peut ajouter un caractère invisible. Rien ne s'affiche pendant la saisie.");

        for ($essai = 0; $essai < self::ESSAIS; $essai++) {
            $motDePasse = (string) $this->secret('Mot de passe');

            if (preg_match('/[\p{Cc}\p{Cf}]/u', $motDePasse) !== 0) {
                $this->error('Le mot de passe contient un caractère invisible. Retape-le sans utiliser AltGr.');

                continue;
            }

            if (! $this->verifier(['password' => $motDePasse], ['password' => ['required', 'string', Password::defaults()]])) {
                continue;
            }

            if (hash_equals($motDePasse, (string) $this->secret('Confirme le mot de passe'))) {
                return $motDePasse;
            }

            $this->error('Les deux mots de passe sont différents. Recommence.');
        }

        return null;
    }

    private function verifier(array $donnees, array $regles): bool
    {
        $validation = Validator::make($donnees, $regles, [], ['name' => 'nom', 'email' => 'e-mail', 'password' => 'mot de passe']);

        foreach ($validation->errors()->all() as $erreur) {
            $this->error($erreur);
        }

        return $validation->passes();
    }
}
