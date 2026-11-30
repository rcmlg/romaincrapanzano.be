<?php

return [

    'titre' => 'Brand guidelines',
    'surtitre' => 'The Crapanzano Martin identity',
    'intro' => 'Our logos, colours and typography, and how to use them properly.',
    'telecharger' => 'Download the logos',
    'telecharger_detail' => 'ZIP: 9 versions in SVG and PNG',
    'telecharger_format' => 'Download :nom as :format',
    'sommaire' => 'On this page',

    'logo' => [
        'titre' => 'The logo',
        'intro' => 'The symbol together with the name. Use this version whenever you can.',
        'horizontal' => 'Horizontal',
        'vertical' => 'Vertical',
        'vertical_blanc' => 'Vertical, white on black',
    ],

    'symbole' => [
        'titre' => 'The symbol',
        'intro' => 'A C wrapped around an M. Use it alone when the name already appears elsewhere or space is tight.',
        'symbole' => 'Colour',
        'noir' => 'Black',
        'blanc' => 'White on black',
        'contour' => 'On black, outlined segment',
        'segment_blanc' => 'On black, white segment',
        'pastille' => 'On black, in a circle',
    ],

    'jauge' => [
        'titre' => 'The logo is a gauge',
        'texte' => 'The three bottom segments fill up as a project moves forward. This display is only for the gauge on this website: anywhere else, always use a complete version of the logo.',
    ],

    'espace' => [
        'titre' => 'Clear space',
        'intro' => 'Leave at least X of clear space around the logo. X is a quarter of the height of the symbol.',
        'alt_logo' => 'Horizontal logo surrounded by its clear space',
        'alt_symbole' => 'Symbol surrounded by its clear space',
        'taille_titre' => 'Minimum size',
        'tailles' => [
            ['nom' => 'Horizontal logo', 'valeur' => '100 px or 25 mm wide'],
            ['nom' => 'Vertical logo', 'valeur' => '80 px or 20 mm wide'],
            ['nom' => 'Symbol', 'valeur' => '24 px or 8 mm wide'],
        ],
    ],

    'couleurs' => [
        'titre' => 'Colours',
        'intro' => 'Black and white come first. Yellow and red are accents.',
        'noir' => 'Black',
        'jaune' => 'Yellow',
        'rouge' => 'Red',
        'blanc' => 'White',
        'copier' => 'Copy the code :hex',
        'copie' => 'Copied',
    ],

    'typographie' => [
        'titre' => 'Typography',
        'intro' => 'Poppins, everywhere. Headings are in capitals with wide letter spacing.',
        'exemple' => 'I imagine. I build. I launch.',
        'graisses' => ['Regular', 'Medium', 'Semi-bold', 'Bold'],
        'licence' => 'Poppins is a free font released under the SIL Open Font License. It does not belong to Crapanzano Martin.',
    ],

    'regles' => [
        'titre' => 'Good practice',
        'faire_titre' => 'Do',
        'faire' => [
            'Use the original files without changing them.',
            'Choose the version that reads best on the background.',
            'Respect the clear space and minimum size.',
            'Choose SVG first. Use PNG when SVG is not suitable.',
        ],
        'eviter_titre' => 'Don’t',
        'eviter' => [
            'etirer' => 'Stretch the logo',
            'incliner' => 'Tilt it',
            'recolorer' => 'Change its colours',
            'effets' => 'Add a shadow or effect',
            'contraste' => 'Place it on a background that hides it',
            'recadrer' => 'Crop it',
        ],
    ],

    'protection' => [
        'titre' => 'Protection and use',
        'mention' => 'Crapanzano Martin logos. Conditions of use apply.',
        'paragraphes' => [
            'These logos identify Crapanzano Martin. Making them available to download does not place them under a free licence. Any present or future rights recognised by law are reserved.',
            'Crapanzano Martin is not a company yet: a private individual is behind the project. Downloading a file gives you no rights in the logos. The uses you can make without asking are listed below.',
        ],
        'autorise_titre' => 'Allowed without asking',
        'autorise' => [
            'Mentioning Crapanzano Martin or its projects in an article, a presentation or school work.',
            'Using the logo to link to this website.',
        ],
        'condition' => 'In these cases, keep the files unchanged and do not suggest a partnership or endorsement. Commercial use always requires written permission.',
        'accord_titre' => 'Written permission required',
        'accord' => [
            'Any commercial use: products, advertising, sales or services.',
            'Use as the logo, name, avatar or icon of another project.',
            'Changing the logos, or creating a logo so similar that it could cause confusion.',
            'Registering the logo, or a sign that could cause confusion, as a trademark or design.',
            'Reselling or redistributing the files, for example in an image library.',
        ],
        'autres' => 'This page only covers the Crapanzano Martin logos. The logos of featured projects, clients and other brands have their own rules.',
        'loi' => 'These rules do not limit any use permitted by law.',
        'contact_titre' => 'Have a request?',
        'contact_texte' => 'Explain where, how and for how long you want to use the logo. Without a written reply, the use is not permitted.',
    ],

];
