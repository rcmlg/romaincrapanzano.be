<?php

return [

    'titre' => 'Charte graphique',
    'surtitre' => "L'identité Crapanzano Martin",
    'intro' => 'Les logos, les couleurs, la typographie et les règles pour bien les utiliser.',
    'telecharger' => 'Télécharger les logos',
    'telecharger_detail' => 'ZIP : 9 versions en SVG et PNG',
    'telecharger_format' => 'Télécharger :nom en :format',
    'sommaire' => 'Sur cette page',

    'logo' => [
        'titre' => 'Le logo',
        'intro' => 'Le symbole accompagné du nom. Utilise cette version en priorité.',
        'horizontal' => 'Horizontal',
        'vertical' => 'Vertical',
        'vertical_blanc' => 'Vertical, blanc sur noir',
    ],

    'symbole' => [
        'titre' => 'Le symbole',
        'intro' => "Un C qui entoure un M. Utilise-le seul quand le nom apparaît déjà ailleurs ou que l'espace manque.",
        'symbole' => 'En couleur',
        'noir' => 'Noir',
        'blanc' => 'Blanc sur noir',
        'contour' => 'Sur noir, segment en contour',
        'segment_blanc' => 'Sur noir, segment blanc',
        'pastille' => 'Sur noir, en pastille',
    ],

    'jauge' => [
        'titre' => 'Le logo est une jauge',
        'texte' => "Les trois segments du bas se remplissent à mesure qu'un projet avance. Cet affichage est réservé à la jauge du site : ailleurs, utilise toujours une version complète du logo.",
    ],

    'espace' => [
        'titre' => "L'espace autour",
        'intro' => 'Laisse autour du logo un espace libre au moins égal à X, soit un quart de la hauteur du symbole.',
        'alt_logo' => 'Logo horizontal entouré de son espace de protection',
        'alt_symbole' => 'Symbole entouré de son espace de protection',
        'taille_titre' => 'Taille minimale',
        'tailles' => [
            ['nom' => 'Logo horizontal', 'valeur' => '100 px ou 25 mm de large'],
            ['nom' => 'Logo vertical', 'valeur' => '80 px ou 20 mm de large'],
            ['nom' => 'Symbole', 'valeur' => '24 px ou 8 mm de large'],
        ],
    ],

    'couleurs' => [
        'titre' => 'Les couleurs',
        'intro' => 'Le noir et le blanc dominent. Le jaune et le rouge restent des accents.',
        'noir' => 'Noir',
        'jaune' => 'Jaune',
        'rouge' => 'Rouge',
        'blanc' => 'Blanc',
        'copier' => 'Copier le code :hex',
        'copie' => 'Copié',
    ],

    'typographie' => [
        'titre' => 'La typographie',
        'intro' => 'Poppins, partout. Les titres sont en capitales, avec des lettres espacées.',
        'exemple' => "J'imagine. Je crée. Je lance.",
        'graisses' => ['Normal', 'Moyen', 'Semi-gras', 'Gras'],
        'licence' => "Poppins est une police libre, publiée sous licence SIL Open Font License. Elle n'appartient pas à Crapanzano Martin.",
    ],

    'regles' => [
        'titre' => 'Les bonnes pratiques',
        'faire_titre' => 'À faire',
        'faire' => [
            "Utilise les fichiers d'origine, sans les modifier.",
            'Choisis la version la plus lisible sur le fond.',
            "Respecte l'espace libre et la taille minimale.",
            'Préfère le SVG. Prends le PNG si le SVG ne convient pas.',
        ],
        'eviter_titre' => 'À éviter',
        'eviter' => [
            'etirer' => 'Étirer le logo',
            'incliner' => "L'incliner",
            'recolorer' => 'Changer ses couleurs',
            'effets' => 'Ajouter une ombre ou un effet',
            'contraste' => 'Le poser sur un fond qui le cache',
            'recadrer' => 'Le recadrer',
        ],
    ],

    'protection' => [
        'titre' => 'Protection et utilisation',
        'mention' => '© :annee Crapanzano Martin. Tous droits réservés.',
        'paragraphes' => [
            "Les logos et les éléments originaux de l'identité visuelle Crapanzano Martin ne sont pas libres de droits. Ils sont protégés dans les limites prévues par la loi, notamment par le droit d'auteur.",
            "Crapanzano Martin n'est pas encore une société. Les droits reviennent à leur titulaire, une personne physique. Télécharger un fichier ne donne aucun droit de propriété : seules les utilisations prévues ci-dessous sont autorisées.",
        ],
        'autorise_titre' => 'Autorisé sans demander',
        'autorise' => [
            'Citer Crapanzano Martin ou ses projets dans un article, une présentation ou un travail scolaire.',
            'Faire un lien vers ce site avec le logo.',
        ],
        'condition' => 'Dans ces cas, garde les fichiers tels quels et ne laisse croire ni à un partenariat, ni à une approbation. Un usage commercial demande toujours un accord écrit.',
        'accord_titre' => 'Accord écrit obligatoire',
        'accord' => [
            'Tout usage commercial : produit, publicité, vente ou service.',
            "L'utilisation comme logo, nom, avatar ou icône d'un autre projet.",
            "La modification des logos ou la création d'un logo qui s'en inspire au point de prêter à confusion.",
            'Le dépôt du logo, ou d\'un signe qui prête à confusion, comme marque, dessin ou modèle.',
            'La revente ou la redistribution des fichiers, par exemple dans une banque d\'images.',
        ],
        'autres' => 'Cette page concerne uniquement les logos Crapanzano Martin. Les logos des projets présentés, des clients et des autres marques ont leurs propres règles.',
        'loi' => 'Ces règles ne limitent pas les utilisations que la loi autorise.',
        'contact_titre' => 'Une demande ?',
        'contact_texte' => "Explique où, comment et pendant combien de temps tu veux utiliser le logo. Sans réponse écrite, l'utilisation n'est pas autorisée.",
    ],

];
