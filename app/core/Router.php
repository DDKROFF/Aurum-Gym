<?php
declare(strict_types=1);

final class Router
{
    /** @var list<array{string,string,string,?array,bool}> */
    private array $routes = [];

    /**
     * @param ?array $roles null — публично; [] — любой авторизованный; ['admin',...] — только указанные роли
     */
    public function add(string $method, string $pattern, string $handler, ?array $roles = null): void
    {
        $regex = '#^' . preg_replace('#\{[a-z]+\}#', '(\d{1,10})', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $handler, $roles, $roles !== null];
    }

    public function get(string $p, string $h, ?array $roles = null): void
    {
        $this->add('GET', $p, $h, $roles);
    }

    public function post(string $p, string $h, ?array $roles = null): void
    {
        $this->add('POST', $p, $h, $roles);
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
        if ($path === '' || preg_match('/[\x00-\x1f]/', $path)) {
            abort(404);
        }
        $base = base_path();
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        $method = strtoupper($method) === 'HEAD' ? 'GET' : strtoupper($method);

        $pathMatched = false;
        foreach ($this->routes as [$m, $regex, $handler, $roles, $private]) {
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($m !== $method) {
                continue;
            }

            if ($method === 'POST' && !Csrf::verify()) {
                abort(419, 'Сессия истекла или форма недействительна. Вернитесь назад и повторите отправку.');
            }

            if ($roles !== null) {
                if (!Auth::check()) {
                    flash('error', 'Войдите, чтобы продолжить.');
                    redirect('/login?next=' . rawurlencode($path));
                }
                if ($roles !== [] && !in_array(Auth::role(), $roles, true)) {
                    abort(403, 'У вас нет доступа к этому разделу.');
                }
                header('Cache-Control: private, no-store');
            }

            [$class, $action] = explode('@', $handler);
            array_shift($matches);
            (new $class())->$action(...array_map('intval', $matches));
            return;
        }

        if ($pathMatched) {
            header('Allow: GET, POST');
            abort(405);
        }
        abort(404);
    }
}
