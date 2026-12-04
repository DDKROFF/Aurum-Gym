<?php
declare(strict_types=1);

/** Экранирование вывода (защита от XSS). Использовать для ЛЮБЫХ динамических данных в HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    $path = parse_url((string) Config::get('app.url', ''), PHP_URL_PATH);
    return is_string($path) ? rtrim($path, '/') : '';
}

function url(string $path = '/'): string
{
    $path = '/' . ltrim($path, '/');
    return base_path() . ($path === '/' ? '/' : $path);
}

function abs_url(string $path = '/'): string
{
    return Security::baseUrl() . url($path);
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . $path;
    $version = '1';
    if (is_file($file)) {
        $hash = hash_file('sha256', $file);
        if ($hash === false) {
            throw new RuntimeException('Unable to hash asset: ' . $file);
        }
        $version = substr($hash, 0, 16);
    }
    return url('/assets/' . $path) . '?v=' . $version;
}

function current_path(): string
{
    $p = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $p = is_string($p) && $p !== '' ? $p : '/';
    $base = base_path();
    if ($base !== '' && ($p === $base || str_starts_with($p, $base . '/'))) {
        $p = substr($p, strlen($base)) ?: '/';
    }
    return $p;
}

/** Допускаются только внутренние пути вида /abc (защита от open redirect). */
function safe_path(string $path): string
{
    if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, '\\') || preg_match('/[\x00-\x1f]/', $path)) {
        return '';
    }
    $base = base_path();
    if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
        $path = substr($path, strlen($base)) ?: '/';
    }
    return $path;
}

function redirect(string $to): never
{
    $to = safe_path($to) ?: '/';
    header('Location: ' . url($to), true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim(str_replace("\0", '', $v)) : $default;
}

function post_int(string $key, int $default = 0): int
{
    $v = post($key);
    return preg_match('/^-?\d{1,10}$/', $v) ? (int) $v : $default;
}

function query(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim(str_replace("\0", '', $v)) : $default;
}

function query_int(string $key, int $default = 0): int
{
    $v = query($key);
    return preg_match('/^\d{1,10}$/', $v) ? (int) $v : $default;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['t' => $type, 'm' => $message];
}

function flash_pull(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($f) ? $f : [];
}

function remember_old(array $data, array $except = ['password', 'password2', 'password_new', 'captcha', '_csrf', 'website']): void
{
    $clean = [];
    foreach ($data as $k => $v) {
        if (is_string($v) && !in_array($k, $except, true)) {
            $clean[$k] = $v;
        }
    }
    $_SESSION['old'] = $clean;
}

/** Старое значение поля формы (уже экранированное). */
function old(string $key, mixed $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function money(mixed $v): string
{
    return number_format((float) $v, 0, ',', "\u{00A0}") . "\u{00A0}₽";
}

function date_ru(?string $d): string
{
    if (!$d) {
        return '—';
    }
    $t = strtotime($d);
    return $t ? date('d.m.Y', $t) : '—';
}

function datetime_ru(?string $d): string
{
    if (!$d) {
        return '—';
    }
    $t = strtotime($d);
    return $t ? date('d.m.Y H:i', $t) : '—';
}

function role_label(string $role): string
{
    return ['admin' => 'Администратор', 'trainer' => 'Тренер', 'client' => 'Клиент'][$role] ?? $role;
}

function pay_label(string $m): string
{
    return ['cash' => 'Наличные', 'card' => 'Банковская карта', 'transfer' => 'Перевод'][$m] ?? $m;
}

function home_for_role(string $role): string
{
    return ['admin' => '/admin', 'trainer' => '/trainer', 'client' => '/cabinet'][$role] ?? '/';
}

function initials(string $name): string
{
    $out = '';
    foreach (preg_split('/\s+/u', trim($name)) ?: [] as $part) {
        if ($part !== '' && mb_strlen($out) < 2) {
            $out .= mb_strtoupper(mb_substr($part, 0, 1));
        }
    }
    return $out !== '' ? $out : '?';
}

/** Аватар: фото пользователя или плейсхолдер с инициалами. */
function avatar(array $u, string $class = ''): string
{
    $name = (string) ($u['full_name'] ?? '?');
    if (!empty($u['photo_file_id'])) {
        return '<img class="avatar ' . e($class) . '" src="' . e(url('/file/photo/' . (int) $u['photo_file_id'])) . '" alt="' . e($name) . '" width="96" height="96" loading="lazy">';
    }
    return '<span class="avatar avatar-ph ' . e($class) . '" aria-hidden="true">' . e(initials($name)) . '</span>';
}

function plural(int $n, string $one, string $few, string $many): string
{
    $n = abs($n) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) {
        return $many;
    }
    if ($n1 > 1 && $n1 < 5) {
        return $few;
    }
    return $n1 === 1 ? $one : $many;
}

function abort(int $code, string $message = ''): never
{
    $titles = [403 => 'Доступ запрещён', 404 => 'Страница не найдена', 405 => 'Метод не поддерживается', 419 => 'Сессия истекла', 429 => 'Слишком много запросов'];
    http_response_code($code);
    View::render('pages/error', [
        'code'    => $code,
        'message' => $message !== '' ? $message : ($titles[$code] ?? 'Ошибка'),
    ], ['title' => 'Ошибка ' . $code, 'noindex' => true]);
    exit;
}

function json_response(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    exit;
}

function paginate(int $total, int $page, int $perPage): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage];
}
