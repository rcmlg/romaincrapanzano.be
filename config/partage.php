<?php

return [

    'chrome_path' => env('BROWSERSHOT_CHROME_PATH'),

    'node_binary' => env('BROWSERSHOT_NODE_BINARY'),

    'no_sandbox' => (bool) env('BROWSERSHOT_NO_SANDBOX', false),

    'formats' => [
        'og' => [1200, 630],
        'story' => [1080, 1920],
    ],

];
