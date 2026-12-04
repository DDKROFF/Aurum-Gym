<?php
declare(strict_types=1);

final class VisitModel
{
    private const BASE = 'SELECT v.*, c.full_name AS client_name, t.full_name AS trainer_name, p.name AS plan_name
        FROM visits v
        JOIN users c ON c.id = v.client_id
        LEFT JOIN users t ON t.id = v.trainer_id
        JOIN memberships m ON m.id = v.membership_id
        JOIN plans p ON p.id = m.plan_id';

    /** Отметка посещения: блокировка строки абонемента, проверка срока/лимита, защита от дублей. @return array{0:bool,1:string} */
    public static function checkIn(int $membershipId, int $trainerId, ?string $comment): array
    {
        return Database::transaction(function () use ($membershipId, $trainerId, $comment): array {
            $m = Database::one(
                'SELECT id, client_id, status_id, start_date, end_date, visits_total, visits_used FROM memberships WHERE id = ? FOR UPDATE',
                [$membershipId]
            );
            if (!$m) {
                return [false, 'Абонемент не найден.'];
            }
            if ((int) $m['status_id'] !== MembershipModel::statusId('active')) {
                return [false, 'Абонемент не активен — посещение невозможно.'];
            }
            $today = date('Y-m-d');
            if ($m['start_date'] > $today || $m['end_date'] < $today) {
                return [false, 'Срок действия абонемента не позволяет отметить посещение.'];
            }
            if ($m['visits_total'] !== null && (int) $m['visits_used'] >= (int) $m['visits_total']) {
                return [false, 'Лимит посещений по абонементу исчерпан.'];
            }
            $recent = (int) Database::value(
                'SELECT COUNT(*) FROM visits WHERE membership_id = ? AND visited_at > ?',
                [$membershipId, date('Y-m-d H:i:s', time() - 600)]
            );
            if ($recent > 0) {
                return [false, 'Посещение уже было отмечено менее 10 минут назад.'];
            }

            Database::insert(
                'INSERT INTO visits (membership_id, client_id, trainer_id, visited_at, comment) VALUES (?,?,?,?,?)',
                [$membershipId, (int) $m['client_id'], $trainerId, date('Y-m-d H:i:s'), $comment]
            );
            Database::exec('UPDATE memberships SET visits_used = visits_used + 1 WHERE id = ?', [$membershipId]);
            if ($m['visits_total'] !== null && (int) $m['visits_used'] + 1 >= (int) $m['visits_total']) {
                Database::exec('UPDATE memberships SET status_id = ? WHERE id = ?', [MembershipModel::statusId('expired'), $membershipId]);
            }
            return [true, 'Посещение отмечено.'];
        });
    }

    public static function forClient(int $clientId, int $limit = 20): array
    {
        return Database::all(self::BASE . ' WHERE v.client_id = ? ORDER BY v.visited_at DESC LIMIT ?', [$clientId, $limit]);
    }

    public static function recent(int $limit): array
    {
        return Database::all(self::BASE . ' ORDER BY v.visited_at DESC LIMIT ?', [$limit]);
    }

    public static function find(int $id): ?array
    {
        return Database::one(self::BASE . ' WHERE v.id = ?', [$id]);
    }

    public static function countFiltered(string $date, string $q): int
    {
        [$w, $p] = self::filter($date, $q);
        return (int) Database::value('SELECT COUNT(*) FROM visits v JOIN users c ON c.id = v.client_id WHERE ' . $w, $p);
    }

    public static function search(string $date, string $q, int $limit, int $offset): array
    {
        [$w, $p] = self::filter($date, $q);
        $p[] = $limit;
        $p[] = $offset;
        return Database::all(self::BASE . ' WHERE ' . $w . ' ORDER BY v.visited_at DESC LIMIT ? OFFSET ?', $p);
    }

    /** @return array{0:string,1:array} */
    private static function filter(string $date, string $q): array
    {
        $where = ['1=1'];
        $params = [];
        if ($date !== '' && Validator::date($date)) {
            $where[] = 'v.visited_at >= ? AND v.visited_at < ?';
            $params[] = $date . ' 00:00:00';
            $params[] = date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00';
        }
        if ($q !== '') {
            $where[] = 'c.full_name LIKE ?';
            $params[] = '%' . addcslashes($q, '\\%_') . '%';
        }
        return [implode(' AND ', $where), $params];
    }

    public static function updateComment(int $id, ?string $comment): void
    {
        Database::exec('UPDATE visits SET comment = ? WHERE id = ?', [$comment, $id]);
    }

    public static function countToday(?int $trainerId = null): int
    {
        $from = date('Y-m-d') . ' 00:00:00';
        $to = date('Y-m-d', strtotime('+1 day')) . ' 00:00:00';
        if ($trainerId === null) {
            return (int) Database::value('SELECT COUNT(*) FROM visits WHERE visited_at >= ? AND visited_at < ?', [$from, $to]);
        }
        return (int) Database::value('SELECT COUNT(*) FROM visits WHERE visited_at >= ? AND visited_at < ? AND trainer_id = ?', [$from, $to, $trainerId]);
    }

    public static function countForClientSince(int $clientId, string $since): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM visits WHERE client_id = ? AND visited_at >= ?', [$clientId, $since]);
    }

    public static function countAllForClient(int $clientId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM visits WHERE client_id = ?', [$clientId]);
    }
}
