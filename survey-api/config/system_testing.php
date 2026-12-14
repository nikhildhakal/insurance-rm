<?php

// Super admin "System Testing" page. Set SYSTEM_TESTING_ENABLED=false to switch it off.
// The server running the queue worker needs Node, the frontend's dev dependencies and PHPUnit.
return [
    'enabled' => env('SYSTEM_TESTING_ENABLED', true),
    'frontend_path' => env('SYSTEM_TESTING_FRONTEND_PATH', base_path('../survey-frontend')),
    'node_binary' => env('SYSTEM_TESTING_NODE', 'node'),
    'php_binary' => env('SYSTEM_TESTING_PHP', PHP_BINARY),
];
