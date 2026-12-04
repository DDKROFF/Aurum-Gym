<?php
declare(strict_types=1);

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;
    private static ?string $dummyHash = null;

    private static function fingerprint(): string
    {
        return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    }

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['uid'] ?? null;
            if (is_int($id)) {
                $u = UserModel::find($id);
                if ($u && (int) $u['is_active'] === 1 && hash_equals((string) ($_SESSION['fp'] ?? ''), self::fingerprint())) {
                    self::$user = $u;
                } else {
                    unset($_SESSION['uid'], $_SESSION['fp']);
                }
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    public static function role(): string
    {
        return (string) (self::user()['role'] ?? 'guest');
    }

    public static function is(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    /** Проверка логина/пароля. Время ответа выравнивается фиктивной проверкой хеша. */
    public static function attempt(string $email, string $password): ?array
    {
        $u = UserModel::findByEmail($email);
        if ($u === null && self::$dummyHash === null) {
            self::$dummyHash = Security::hash('dummy-password-' . bin2hex(random_bytes(4)));
        }
        $ok = password_verify($password, $u['password_hash'] ?? (string) self::$dummyHash);
        if ($u === null || !$ok || (int) $u['is_active'] !== 1) {
            return null;
        }
        if (password_needs_rehash($u['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT)) {
            UserModel::updatePassword((int) $u['id'], Security::hash($password));
        }
        return $u;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true); // защита от фиксации сессии
        $_SESSION['uid'] = (int) $user['id'];
        $_SESSION['fp'] = self::fingerprint();
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        self::$user = $user;
        self::$loaded = true;
        UserModel::touchLogin((int) $user['id']);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
        self::$user = null;
        self::$loaded = true;
    }
}
