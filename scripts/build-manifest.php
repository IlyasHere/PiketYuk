<?php

require __DIR__.'/../vendor/autoload.php';

$_ENV['COMPOSER_VENDOR_DIR'] = dirname(__DIR__).'/vendor';
$_SERVER['COMPOSER_VENDOR_DIR'] = $_ENV['COMPOSER_VENDOR_DIR'];

$app = require __DIR__.'/../backend/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$app->make(Illuminate\Foundation\PackageManifest::class)->build();
