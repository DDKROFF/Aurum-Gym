<?php
declare(strict_types=1);

/**
 * Front controller. В XAMPP запускается из /Aurum-Gym/public; на сервере public/ — document root.
 * Dev-сервер:  php -S 127.0.0.1:8000 -t public public/index.php
 */
if (PHP_SAPI === 'cli-server') {
    $path = (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $file = __DIR__ . $path;
    if ($path !== '/' && is_file($file) && !str_ends_with($file, '.php')) {
        return false; // статика
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

/** @var Router $router */
$router = require APP_PATH . '/routes.php';
$router->dispatch((string) $_SERVER['REQUEST_METHOD'], (string) $_SERVER['REQUEST_URI']);
