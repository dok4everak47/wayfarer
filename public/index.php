<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// PHP 8.5 deprecates PDO::MYSQL_ATTR_SSL_CA used internally by the framework
// config. Those E_DEPRECATED notices must not leak into responses (e.g. the
// .ics export). They remain logged; they just aren't rendered to the client.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

// Bootstrap Laravel and handle the request...
(require_once __DIR__.'/../bootstrap/app.php')
    ->handleRequest(Request::capture());
