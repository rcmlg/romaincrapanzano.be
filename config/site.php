<?php

return [

    'locales' => [
        'fr' => ['nom' => 'Français', 'intl' => 'fr-BE'],
        'nl' => ['nom' => 'Nederlands', 'intl' => 'nl-BE'],
        'de' => ['nom' => 'Deutsch', 'intl' => 'de-BE'],
        'en' => ['nom' => 'English', 'intl' => 'en-GB'],
    ],

    'segments' => [
        'projets' => ['fr' => 'projets', 'nl' => 'projecten', 'de' => 'projekte', 'en' => 'projects'],
        'avancement' => ['fr' => 'avancement', 'nl' => 'voortgang', 'de' => 'fortschritt', 'en' => 'progress'],
        'charte' => ['fr' => 'charte-graphique', 'nl' => 'huisstijl', 'de' => 'markenrichtlinien', 'en' => 'brand'],
        'holding' => ['fr' => 'holding', 'nl' => 'holding', 'de' => 'holding', 'en' => 'holding'],
    ],

    'contacts' => [
        'email' => env('SITE_EMAIL'),
        'linkedin' => env('SITE_LINKEDIN'),
        'github' => env('SITE_GITHUB'),
        'instagram' => env('SITE_INSTAGRAM'),
    ],

];
