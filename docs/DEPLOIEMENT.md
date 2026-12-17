# Mise en production (Linux)

## Prérequis serveur

- PHP 8.4+ avec `gd`, `exif`, `fileinfo`, `pdo_mysql`
- MySQL 8 ou MariaDB 10.4+
- Node 22+ (build des assets **et** images de partage)
- Chrome ou Chromium (images de partage via Browsershot), par ex. `apt install chromium`

## Première installation

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # installe aussi puppeteer pour Browsershot
cp .env.example .env && php artisan key:generate
php artisan migrate --force
php artisan db:seed --force      # rôles, compte admin (ADMIN_EMAIL / ADMIN_PASSWORD) et fiches de départ en brouillon
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Le serveur web pointe sur `public/`.

## Variables `.env` propres au projet

| Variable                                                       | Rôle                                                                              |
| -------------------------------------------------------------- | --------------------------------------------------------------------------------- |
| `APP_ENV=production`, `APP_URL=https://…`                      | URLs absolues, sitemap, `robots.txt` (indexation ouverte seulement en production) |
| `APP_LOCALE=fr`                                                | Langue par défaut                                                                 |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`                  | Compte admin créé par le seeder (à vider ensuite)                                 |
| `BROWSERSHOT_CHROME_PATH`                                      | Chemin de Chrome/Chromium (ex. `/usr/bin/chromium`) ; vide = Chrome de puppeteer  |
| `BROWSERSHOT_NO_SANDBOX=true`                                  | Si Chrome tourne en root (conteneur, certains VPS)                                |
| `SITE_EMAIL`, `SITE_LINKEDIN`, `SITE_GITHUB`, `SITE_INSTAGRAM` | Contacts affichés sur le site ; un champ vide n'apparaît nulle part               |
| `ANTHROPIC_API_KEY`                                            | Bouton « Traduire depuis le FR » ; vide = bouton masqué                           |
| `TRADUCTION_MODELE`                                            | Modèle Claude utilisé pour la traduction (par défaut `claude-opus-5-5`)           |
| `QUEUE_CONNECTION=database`                                    | Les images de partage sont générées en arrière-plan                               |

## Worker de file d'attente

Les images de partage (Open Graph + story, 4 langues) sont générées par une tâche en file d'attente
à chaque publication ou modification d'un projet publié. Il faut un worker permanent, par ex. avec Supervisor :

```ini
[program:crapanzano-queue]
command=php /var/www/crapanzano/artisan queue:work --tries=2 --timeout=300
autostart=true
autorestart=true
user=www-data
```

Après un changement de logo ou des règles d'utilisation, recrée les fichiers à télécharger sur le PC avec
`php artisan charte:kit`, puis envoie `public/brand/kit` sur GitHub.

Pour (re)générer toutes les images d'un coup : `php artisan projets:images`.

## Après chaque mise à jour

```bash
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
```

## Sur o2switch

Le code est dans `~/romaincrapanzano.be`, hors de la racine web. Chaque élément de `public/` est relié dans
`~/public_html` par un lien symbolique : le `.env` et la base ne sont jamais accessibles depuis Internet.
Le dossier `~/public_html/.well-known` sert aux certificats HTTPS et ne doit pas être supprimé.

- **Base** : SQLite, dans `database/database.sqlite` (à sauvegarder, avec `storage/app/public`).
- **Interface** : compilée sur le PC (`npm run build`), puis `public/build` est envoyé sur le serveur.
- **Images de partage** : le serveur n'a pas Chrome. Elles sont générées sur le PC avec la vraie adresse, puis
  `storage/app/public/partage` est envoyé. Avec `QUEUE_CONNECTION=database` et sans worker, publier un projet
  en ligne fonctionne, mais ne crée pas ses images. Le bouton « Créer maintenant » ne fonctionne pas en ligne.
- **Compte admin** : `php artisan admin:creer` demande le nom, l'e-mail et le mot de passe (12 caractères minimum,
  avec majuscule, minuscule, chiffre et symbole).

Mise à jour, en SSH, après l'envoi du code sur GitHub (si l'interface change, envoie aussi `public/build`) :

```bash
cd ~/romaincrapanzano.be
git pull --ff-only
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

## Recrutement

- **Rôles** : après la première migration du recrutement, lance `php artisan db:seed --class=RolesSeeder --force`
  pour créer le rôle recruteur et ses droits.
- **Purge des données (6 mois)** : `php artisan recrutement:purger` tourne chaque jour à 3 h 30 grâce au planificateur.
  Il faut une tâche cron qui lance le planificateur chaque minute :
  `* * * * * cd ~/romaincrapanzano.be && php artisan schedule:run >> /dev/null 2>&1`
- **E-mails** : les codes, les liens privés, les messages et les décisions partent tout de suite, sans file d'attente.
  Renseigne `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`
  et `MAIL_FROM_NAME` dans le `.env` du serveur. Sans eux, aucun candidat ne peut recevoir son code.

Les projets et leurs photos ne sont pas dans le dépôt : ils se gèrent dans l'admin du site en ligne.
N'importe pas la base du PC par-dessus celle du serveur, tu perdrais les changements faits en ligne.

## En local (Windows / XAMPP)

- `php artisan serve --port=8010` + `npm run dev` + `php artisan queue:listen`
  (configurés dans `.claude/launch.json`), ou via Apache : `http://localhost/cm-crapanzano-martin/public/`
- `php artisan db:seed` recrée les fiches de départ manquantes, en brouillon, sans écraser celles qui existent.
- **Ne lance pas** `php artisan migrate:fresh` : cette commande efface tous tes projets et tes comptes.
