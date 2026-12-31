<?php

use Kohana\Kohana;

return [
    // Enable the API browser. Set to true or false.
    'api_browser' => true,
    // Enable these packages in the API browser. Set to true for all packages or to a string of comma-separated
    // packages, using 'None' for a class with no @package.
    // Example: 'api_packages' => 'Kohana,Kohana/Database,Kohana/ORM,None',
    'api_packages' => true,
    // Enables Disqus comments on the API and User Guide pages
    'show_comments' => Kohana::$environment === Kohana::PRODUCTION,
    // Leave this alone
    'modules' => [
        // This should be the path to this module's user guide pages, without the 'guide/'. Ex: '/guide/module-name/' would be 'module-name'
        'userguide' => [
            // Whether this module's user guide pages should be shown
            'enabled' => true,
            // The name that should show up on the user guide index page
            'name' => 'User Guide',
            // A short description of this module, shown on the index page
            'description' => 'Documentation viewer and api generation.',
            // Copyright message, shown in the footer for this module
            'copyright' => '&copy; 2008–2014 Kohana Team',
        ]
    ],
];
