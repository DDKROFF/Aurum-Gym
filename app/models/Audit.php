<?php
declare(strict_types=1);

/** Журнал действий (аудит). Детали пишутся через подготовленные выражения. */
final class Audit
{
    public static function log(string $action, string $details = '', ?int $userId = null): void
    {
        try {
            Database::exec(
                'INSERT INTO audit_log (user_id, action, details, ip, created_at) VALUES (?,?,?,?,?)',
                [$userId ?? (Auth::check() ? Auth::id() : null), mb_substr($action, 0, 60), mb_substr($details, 0, 500), Security::ip(), date('Y-m-d H:i:s')]
            );
        } catch (Throwable $e) {
            error_log('Audit failed: ' . $e->getMessage());
        }
    }
}
