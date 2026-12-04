<?php
declare(strict_types=1);

final class PlanModel
{
    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM plans' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, price';
        return Database::all($sql);
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM plans WHERE id = ?', [$id]);
    }

    public static function create(array $d): int
    {
        return Database::insert(
            'INSERT INTO plans (name, description, duration_days, visits_limit, price, sort_order, is_active, created_at) VALUES (?,?,?,?,?,?,1,?)',
            [$d['name'], $d['description'], $d['duration_days'], $d['visits_limit'], $d['price'], $d['sort_order'], date('Y-m-d H:i:s')]
        );
    }

    public static function update(int $id, array $d): void
    {
        Database::exec(
            'UPDATE plans SET name = ?, description = ?, duration_days = ?, visits_limit = ?, price = ?, sort_order = ? WHERE id = ?',
            [$d['name'], $d['description'], $d['duration_days'], $d['visits_limit'], $d['price'], $d['sort_order'], $id]
        );
    }

    public static function toggle(int $id): void
    {
        Database::exec('UPDATE plans SET is_active = 1 - is_active WHERE id = ?', [$id]);
    }
}
