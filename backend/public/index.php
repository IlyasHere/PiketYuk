<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Contracts\Http\Kernel;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$request = Request::capture();
$kernel = $app->make(Kernel::class);
$response = $kernel->handle($request);
try {
    $response->send();
} catch (Throwable $exception) {
    if (! headers_sent()) {
        throw $exception;
    }

    report($exception);
}

try {
    $kernel->terminate($request, $response);
} catch (Throwable $exception) {
    // Respons sudah dikirim; exception terminasi hanya boleh dicatat.
    report($exception);
}
