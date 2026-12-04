<?php
declare(strict_types=1);

/** Отчёты и выручка. Отменённые абонементы в выручку не входят. */
final class ReportModel
{
    private static function range(string $from, string $to): array
    {
        return [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'];
    }

    public static function summary(string $from, string $to): array
    {
        [$a, $b] = self::range($from, $to);
        $row = Database::one(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(m.price_paid),0) AS revenue, COALESCE(AVG(m.price_paid),0) AS avg_check,
                    COALESCE(SUM(m.price - m.price_paid),0) AS discounts
               FROM memberships m JOIN membership_statuses s ON s.id = m.status_id
              WHERE m.created_at >= ? AND m.created_at < ? AND s.code <> 'cancelled'",
            [$a, $b]
        );
        $row['visits'] = (int) Database::value('SELECT COUNT(*) FROM visits WHERE visited_at >= ? AND visited_at < ?', [$a, $b]);
        $row['new_clients'] = (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'client' AND created_at >= ? AND created_at < ?", [$a, $b]);
        return $row ?? [];
    }

    public static function byPlan(string $from, string $to): array
    {
        [$a, $b] = self::range($from, $to);
        return Database::all(
            "SELECT p.name, COUNT(*) AS cnt, SUM(m.price_paid) AS revenue
               FROM memberships m JOIN plans p ON p.id = m.plan_id JOIN membership_statuses s ON s.id = m.status_id
              WHERE m.created_at >= ? AND m.created_at < ? AND s.code <> 'cancelled'
              GROUP BY p.id, p.name ORDER BY revenue DESC",
            [$a, $b]
        );
    }

    public static function byMethod(string $from, string $to): array
    {
        [$a, $b] = self::range($from, $to);
        return Database::all(
            "SELECT m.payment_method, COUNT(*) AS cnt, SUM(m.price_paid) AS revenue
               FROM memberships m JOIN membership_statuses s ON s.id = m.status_id
              WHERE m.created_at >= ? AND m.created_at < ? AND s.code <> 'cancelled'
              GROUP BY m.payment_method ORDER BY revenue DESC",
            [$a, $b]
        );
    }

    public static function byDay(string $from, string $to): array
    {
        [$a, $b] = self::range($from, $to);
        return Database::all(
            "SELECT DATE(m.created_at) AS d, COUNT(*) AS cnt, SUM(m.price_paid) AS revenue
               FROM memberships m JOIN membership_statuses s ON s.id = m.status_id
              WHERE m.created_at >= ? AND m.created_at < ? AND s.code <> 'cancelled'
              GROUP BY DATE(m.created_at) ORDER BY d",
            [$a, $b]
        );
    }

    public static function byMonth(int $months = 6): array
    {
        $from = date('Y-m-01 00:00:00', strtotime('-' . ($months - 1) . ' months'));
        return Database::all(
            "SELECT DATE_FORMAT(m.created_at, '%Y-%m') AS ym, COUNT(*) AS cnt, SUM(m.price_paid) AS revenue
               FROM memberships m JOIN membership_statuses s ON s.id = m.status_id
              WHERE m.created_at >= ? AND s.code <> 'cancelled'
              GROUP BY ym ORDER BY ym",
            [$from]
        );
    }

    public static function trainerLoad(string $from, string $to): array
    {
        [$a, $b] = self::range($from, $to);
        return Database::all(
            'SELECT t.full_name, COUNT(*) AS cnt FROM visits v JOIN users t ON t.id = v.trainer_id
              WHERE v.visited_at >= ? AND v.visited_at < ? GROUP BY t.id, t.full_name ORDER BY cnt DESC',
            [$a, $b]
        );
    }

    public static function publicStats(): array
    {
        return [
            'clients'     => (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'client' AND is_active = 1"),
            'trainers'    => (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'trainer' AND is_active = 1"),
            'active'      => (int) Database::value("SELECT COUNT(*) FROM memberships m JOIN membership_statuses s ON s.id = m.status_id WHERE s.code = 'active'"),
            'visits'      => (int) Database::value('SELECT COUNT(*) FROM visits'),
        ];
    }
}
