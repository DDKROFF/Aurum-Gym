<?php
declare(strict_types=1);

final class MembershipModel
{
    public const STATUSES = ['pending', 'active', 'frozen', 'expired', 'cancelled'];
    private static array $statusCache = [];

    private const BASE = 'SELECT m.*, s.code AS status_code, s.title AS status_title, p.name AS plan_name,
            u.full_name AS client_name, u.email AS client_email, u.phone AS client_phone, sel.full_name AS seller_name
        FROM memberships m
        JOIN membership_statuses s ON s.id = m.status_id
        JOIN plans p ON p.id = m.plan_id
        JOIN users u ON u.id = m.client_id
        LEFT JOIN users sel ON sel.id = m.sold_by';

    public static function statusId(string $code): int
    {
        if (!isset(self::$statusCache[$code])) {
            self::$statusCache[$code] = (int) Database::value('SELECT id FROM membership_statuses WHERE code = ?', [$code]);
        }
        return self::$statusCache[$code];
    }

    public static function statuses(): array
    {
        return Database::all('SELECT code, title FROM membership_statuses ORDER BY id');
    }

    /** Актуализация статусов: начало действия и истечение срока / лимита. */
    public static function sync(): void
    {
        $today = date('Y-m-d');
        Database::exec(
            'UPDATE memberships SET status_id = ? WHERE status_id = ? AND start_date <= ?',
            [self::statusId('active'), self::statusId('pending'), $today]
        );
        Database::exec(
            'UPDATE memberships SET status_id = ? WHERE status_id = ? AND (end_date < ? OR (visits_total IS NOT NULL AND visits_used >= visits_total))',
            [self::statusId('expired'), self::statusId('active'), $today]
        );
    }

    public static function find(int $id): ?array
    {
        return Database::one(self::BASE . ' WHERE m.id = ?', [$id]);
    }

    public static function forClient(int $clientId): array
    {
        return Database::all(self::BASE . ' WHERE m.client_id = ? ORDER BY m.created_at DESC, m.id DESC', [$clientId]);
    }

    /** @return array{0:string,1:array} */
    private static function filter(string $status, string $q, string $from, string $to): array
    {
        $where = ['1=1'];
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 's.code = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $l = '%' . addcslashes($q, '\\%_') . '%';
            $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR m.doc_number LIKE ?)';
            array_push($params, $l, $l, $l);
        }
        if ($from !== '' && Validator::date($from)) {
            $where[] = 'm.created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if ($to !== '' && Validator::date($to)) {
            $where[] = 'm.created_at < ?';
            $params[] = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';
        }
        return [implode(' AND ', $where), $params];
    }

    public static function count(string $status = '', string $q = '', string $from = '', string $to = ''): int
    {
        [$w, $p] = self::filter($status, $q, $from, $to);
        return (int) Database::value(
            'SELECT COUNT(*) FROM memberships m JOIN membership_statuses s ON s.id = m.status_id JOIN users u ON u.id = m.client_id WHERE ' . $w,
            $p
        );
    }

    public static function search(string $status, string $q, int $limit, int $offset, string $from = '', string $to = ''): array
    {
        [$w, $p] = self::filter($status, $q, $from, $to);
        $p[] = $limit;
        $p[] = $offset;
        return Database::all(self::BASE . ' WHERE ' . $w . ' ORDER BY m.created_at DESC, m.id DESC LIMIT ? OFFSET ?', $p);
    }

    /** Реестр продаж за период (для отчёта и CSV). Отменённые не входят. */
    public static function salesRegister(string $from, string $to): array
    {
        return Database::all(
            self::BASE . " WHERE m.created_at >= ? AND m.created_at < ? AND s.code <> 'cancelled' ORDER BY m.created_at, m.id",
            [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00']
        );
    }

    public static function expiringSoon(int $days, int $limit): array
    {
        return Database::all(
            self::BASE . " WHERE s.code = 'active' AND m.end_date BETWEEN ? AND ? ORDER BY m.end_date LIMIT ?",
            [date('Y-m-d'), date('Y-m-d', strtotime('+' . $days . ' days')), $limit]
        );
    }

    /** Оформление продажи абонемента (атомарно). */
    public static function sell(int $clientId, int $planId, string $start, string $method, int $discount, ?string $note, int $sellerId): int
    {
        return (int) Database::transaction(function () use ($clientId, $planId, $start, $method, $discount, $note, $sellerId): int {
            $plan = Database::one('SELECT * FROM plans WHERE id = ? AND is_active = 1', [$planId]);
            if (!$plan) {
                throw new RuntimeException('Тариф недоступен.');
            }
            $startDt = new DateTimeImmutable($start);
            $end = $startDt->modify('+' . max(0, (int) $plan['duration_days'] - 1) . ' days')->format('Y-m-d');
            $price = (float) $plan['price'];
            $paid = round($price * (100 - $discount) / 100, 2);
            $statusCode = $start <= date('Y-m-d') ? 'active' : 'pending';

            $id = Database::insert(
                'INSERT INTO memberships (client_id, plan_id, status_id, start_date, end_date, visits_total, visits_used, price, discount_percent, price_paid, payment_method, note, sold_by, created_at)
                 VALUES (?,?,?,?,?,?,0,?,?,?,?,?,?,?)',
                [$clientId, $planId, self::statusId($statusCode), $start, $end, $plan['visits_limit'] === null ? null : (int) $plan['visits_limit'],
                 number_format($price, 2, '.', ''), $discount, number_format($paid, 2, '.', ''), $method, $note, $sellerId, date('Y-m-d H:i:s')]
            );
            Database::exec('UPDATE memberships SET doc_number = ? WHERE id = ?', [sprintf('AG-%s-%05d', date('y'), $id), $id]);
            return $id;
        });
    }

    public static function setStatus(int $id, string $code): bool
    {
        if (!in_array($code, self::STATUSES, true)) {
            return false;
        }
        return Database::exec('UPDATE memberships SET status_id = ? WHERE id = ?', [self::statusId($code), $id]) > 0;
    }
}
