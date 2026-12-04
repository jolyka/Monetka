<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Initialize a unique key on the server when this packaged install is first opened.
$environmentPath = __DIR__.'/../.env';
$settings = @file_get_contents($environmentPath);

if ($settings !== false && preg_match('/^APP_KEY=[ \t]*$/m', $settings)) {
    $environment = @fopen($environmentPath, 'r+');

    if ($environment === false || ! flock($environment, LOCK_EX)) {
        http_response_code(500);
        exit('The application environment is not writable.');
    }

    try {
        rewind($environment);
        $settings = stream_get_contents($environment);

        if ($settings === false) {
            throw new RuntimeException('Unable to read the application environment.');
        }

        if (preg_match('/^APP_KEY=[ \t]*$/m', $settings)) {
            $updated = preg_replace(
                '/^APP_KEY=[ \t]*$/m',
                'APP_KEY=base64:'.base64_encode(random_bytes(32)),
                $settings,
                1,
                $replacements,
            );

            if ($updated === null || $replacements !== 1) {
                throw new RuntimeException('Unable to initialize the application key.');
            }

            rewind($environment);
            if (! ftruncate($environment, 0) || fwrite($environment, $updated) !== strlen($updated) || ! fflush($environment)) {
                throw new RuntimeException('Unable to save the application key.');
            }
        }
    } finally {
        flock($environment, LOCK_UN);
        fclose($environment);
    }
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
