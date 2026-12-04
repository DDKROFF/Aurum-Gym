<?php
declare(strict_types=1);
$config = [
    'app' => [
        'name'     => 'AURUM GYM',
        'tagline'  => 'Мы способствуем вашему росту',
        'url'      => rtrim((string) (getenv('APP_URL') ?: 'http://localhost/Aurum-Gym/public'), '/'),
        'debug'    => getenv('APP_DEBUG') === '1',
        'timezone' => 'Europe/Moscow',
        'secret'   => getenv('APP_SECRET') ?: 'CHANGE_ME_TO_LONG_RANDOM_STRING',
        'phone'    => '+7 (495) 000-00-00',
        'email'    => 'club@AURUM-gym.example',
        'address'  => 'Москва, Пресненская наб., 12',
        'hours'    => 'Ежедневно 06:00 – 24:00',
    ],
    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME') ?: 'aurum_gym',
        'user'    => getenv('DB_USER') ?: 'aurum',
        'pass'    => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'upload' => [
        'dir'           => STORAGE_PATH . '/uploads',
        'photo_max'     => 3 * 1024 * 1024,
        'doc_max'       => 5 * 1024 * 1024,
        'docs_per_user' => 10,
    ],
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}

return $config;
