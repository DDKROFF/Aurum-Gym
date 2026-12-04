<?php
declare(strict_types=1);

final class UserModel
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM users WHERE email = ?', [mb_strtolower($email)]);
    }

    public static function create(string $email, string $hash, string $name, ?string $phone, string $role = 'client'): int
    {
        return Database::insert(
            'INSERT INTO users (email, password_hash, full_name, phone, role, is_active, created_at) VALUES (?,?,?,?,?,1,?)',
            [mb_strtolower($email), $hash, $name, $phone, $role, date('Y-m-d H:i:s')]
        );
    }

    public static function updateProfile(int $id, array $d): void
    {
        Database::exec(
            'UPDATE users SET full_name = ?, phone = ?, birth_date = ?, emergency_contact = ?, goal = ?, specialization = ?, bio = ? WHERE id = ?',
            [$d['full_name'], $d['phone'], $d['birth_date'], $d['emergency_contact'], $d['goal'], $d['specialization'], $d['bio'], $id]
        );
    }

    public static function updatePassword(int $id, string $hash): void
    {
        Database::exec('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $id]);
    }

    public static function setPhoto(int $id, ?int $fileId): void
    {
        Database::exec('UPDATE users SET photo_file_id = ? WHERE id = ?', [$fileId, $id]);
    }

    public static function setRole(int $id, string $role): void
    {
        Database::exec('UPDATE users SET role = ? WHERE id = ?', [$role, $id]);
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::exec('UPDATE users SET is_active = ? WHERE id = ?', [$active ? 1 : 0, $id]);
    }

    public static function touchLogin(int $id): void
    {
        Database::exec('UPDATE users SET last_login_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }

    private static function like(string $q): string
    {
        return '%' . addcslashes($q, '\\%_') . '%';
    }

    /** @return array{0:string,1:array} */
    private static function filter(string $q, string $role): array
    {
        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(full_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
            $l = self::like($q);
            array_push($params, $l, $l, $l);
        }
        if (in_array($role, ['admin', 'trainer', 'client'], true)) {
            $where[] = 'role = ?';
            $params[] = $role;
        }
        return [implode(' AND ', $where), $params];
    }

    public static function count(string $q = '', string $role = ''): int
    {
        [$w, $p] = self::filter($q, $role);
        return (int) Database::value('SELECT COUNT(*) FROM users WHERE ' . $w, $p);
    }

    public static function search(string $q, string $role, int $limit, int $offset): array
    {
        [$w, $p] = self::filter($q, $role);
        $p[] = $limit;
        $p[] = $offset;
        return Database::all('SELECT * FROM users WHERE ' . $w . ' ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?', $p);
    }

    /** Поиск клиентов для тренера (с данными об активном абонементе). */
    public static function searchClients(string $q, int $limit): array
    {
        $l = self::like($q);
        return Database::all(
            "SELECT u.id, u.full_name, u.email, u.phone, u.photo_file_id,
                    (SELECT COUNT(*) FROM memberships m JOIN membership_statuses s ON s.id = m.status_id
                      WHERE m.client_id = u.id AND s.code = 'active') AS active_count
               FROM users u
              WHERE u.role = 'client' AND u.is_active = 1 AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)
              ORDER BY u.full_name LIMIT ?",
            [$l, $l, $l, $limit]
        );
    }

    public static function clientsForSelect(): array
    {
        return Database::all("SELECT id, full_name, email FROM users WHERE role = 'client' AND is_active = 1 ORDER BY full_name LIMIT 2000");
    }

    public static function trainersPublic(int $limit = 0): array
    {
        $sql = "SELECT id, full_name, specialization, bio, photo_file_id FROM users WHERE role = 'trainer' AND is_active = 1 ORDER BY id";
        if ($limit > 0) {
            return Database::all($sql . ' LIMIT ?', [$limit]);
        }
        return Database::all($sql);
    }

    public static function countByRole(): array
    {
        $out = ['admin' => 0, 'trainer' => 0, 'client' => 0];
        foreach (Database::all('SELECT role, COUNT(*) AS n FROM users WHERE is_active = 1 GROUP BY role') as $r) {
            $out[$r['role']] = (int) $r['n'];
        }
        return $out;
    }
}
