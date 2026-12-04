<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');

mb_internal_encoding('UTF-8');

spl_autoload_register(static function (string $class): void {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $file = APP_PATH . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require APP_PATH . '/core/helpers.php';

$envFile = BASE_PATH . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v, " \t\"'");
        if (preg_match('/^[A-Z0-9_]+$/', $k) && getenv($k) === false) {
            putenv($k . '=' . $v);
        }
    }
}

Config::load(require APP_PATH . '/config/config.php');
date_default_timezone_set((string) Config::get('app.timezone', 'UTC'));

if (!is_dir(STORAGE_PATH . '/logs')) {
    @mkdir(STORAGE_PATH . '/logs', 0750, true);
}
error_reporting(E_ALL);
ini_set('display_errors', Config::get('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');

set_exception_handler(static function (Throwable $e): void {
    error_log('[' . get_class($e) . '] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    try {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        View::render('pages/error', ['code' => 500, 'message' => 'Внутренняя ошибка сервера. Мы уже разбираемся.'], ['title' => 'Ошибка 500', 'noindex' => true]);
    } catch (Throwable) {
        echo 'Внутренняя ошибка сервера.';
    }
});

if (PHP_SAPI !== 'cli') {
    Security::headers();
    Session::start();
}
