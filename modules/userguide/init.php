<?php

use Kohana\Kohana;
use Kohana\Route;

// Static file serving (CSS, JS, images)
Route::set('docs/media', 'guide-media(/<file>)', ['file' => '.+'])
    ->defaults([
        'controller' => 'UserGuide',
        'action' => 'media',
        'file' => null,
    ]);

// API Browser, if enabled
if (Kohana::$config->load('userguide.api_browser') === true) {
    Route::set('docs/api', 'guide-api(/<class>)', ['class' => '[\w\\\\\x2F]+'])
        ->defaults([
            'controller' => 'UserGuide',
            'action' => 'api',
            'class' => null,
    ]);
}

// User Guide pages, in modules
Route::set('docs/guide', 'guide(/<module>(/<page>))', ['page' => '.+'])
    ->defaults([
        'controller' => 'UserGuide',
        'action' => 'docs',
        'module' => '',
    ]);
