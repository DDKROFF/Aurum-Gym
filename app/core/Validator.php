<?php
declare(strict_types=1);

final class Validator
{
    public static function email(string $v): bool
    {
        return mb_strlen($v) <= 190 && filter_var($v, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function name(string $v): bool
    {
        return (bool) preg_match("/^[\p{L}\p{M}][\p{L}\p{M}\s'.\-]{1,118}[\p{L}\p{M}.]$/u", $v);
    }

    public static function phone(string $v): bool
    {
        return (bool) preg_match('/^\+?[0-9\s().\-]{6,32}$/', $v);
    }

    public static function date(string $v): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $v);
        return $d !== false && $d->format('Y-m-d') === $v;
    }

    /** Возвращает текст ошибки или null, если пароль подходит. */
    public static function password(string $v): ?string
    {
        if (mb_strlen($v) < 10) {
            return 'Пароль должен содержать не менее 10 символов.';
        }
        if (mb_strlen($v) > 128) {
            return 'Пароль слишком длинный.';
        }
        if (!preg_match('/\p{L}/u', $v) || !preg_match('/\d/', $v)) {
            return 'Пароль должен содержать буквы и цифры.';
        }
        return null;
    }

    public static function len(string $v, int $max): bool
    {
        return mb_strlen($v) <= $max;
    }
}
