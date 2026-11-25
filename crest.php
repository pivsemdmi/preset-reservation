<?php

/**
 * Crest configuration. Run `crest config:show` to see every value and where
 * it came from.
 */

declare(strict_types=1);

return [
    'flavor'    => 'mvc',
    'namespace' => 'App',
    'bootstrap' => App\AppFront::class,
    'models'    => [
        // Property names in camelCase. A change renames the properties of
        // each model, so choose before the first make:model.
        'camelCase' => false,
        // Protected properties with a getter and a setter for each, as
        // devtools --get-set. A change changes the base of each model.
        'getSet'    => false,
        // The class name of a table, when the default name does not fit,
        // e.g. 'user_logins' => 'Login'.
        'classes'   => [],
    ],
    'templateEngine' => 'volt',
    'paths'     => [
        'command'    => 'src/Command',
        'controller' => 'src/Controllers',
        'form'       => 'src/Forms',
        'model'      => 'src/Models',
        'module'     => 'src/Modules',
        'provider'   => 'src/Providers',
        'views'      => 'themes/default',
    ],
    'runtime'   => ['type' => 'docker', 'service' => 'app'],
];
