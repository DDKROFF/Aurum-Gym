<?php
declare(strict_types=1);

/** Ограничение частоты запросов (защита от перебора паролей и спама) на основе таблицы rate_limits. */
final class RateLimiter
{
    private static function key(string $key): string
    {
        return hash('sha256', $key);
    }

    public static function tooMany(string $bucket, string $key, int $max, int $windowSeconds): bool
    {
        $since = date('Y-m-d H:i:s', time() - $windowSeconds);
        $n = (int) Database::value(
            'SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND rkey = ? AND created_at > ?',
            [$bucket, self::key($key), $since]
        );
        return $n >= $max;
    }

    public static function hit(string $bucket, string $key): void
    {
        Database::exec('INSERT INTO rate_limits (bucket, rkey, created_at) VALUES (?, ?, ?)', [$bucket, self::key($key), date('Y-m-d H:i:s')]);
        if (random_int(1, 50) === 1) {
            Database::exec('DELETE FROM rate_limits WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        }
    }
}
