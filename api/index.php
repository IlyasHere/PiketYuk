<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

require __DIR__.'/../vendor/autoload.php';

// Package discovery memakai vendor di root proyek Vercel, bukan backend/vendor.
$_ENV['COMPOSER_VENDOR_DIR'] = dirname(__DIR__).'/vendor';
$_SERVER['COMPOSER_VENDOR_DIR'] = $_ENV['COMPOSER_VENDOR_DIR'];

/** @var Application $app */
$app = require __DIR__.'/../backend/bootstrap/app.php';
$app->handleRequest(Request::capture());
