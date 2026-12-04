<?php
declare(strict_types=1);

final class MessageModel
{
    public static function create(?int $userId, string $name, string $email, string $body): int
    {
        return Database::insert(
            'INSERT INTO messages (user_id, name, email, body, ip, is_read, created_at) VALUES (?,?,?,?,?,0,?)',
            [$userId, $name, $email, $body, Security::ip(), date('Y-m-d H:i:s')]
        );
    }

    public static function count(): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM messages');
    }

    public static function unread(): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM messages WHERE is_read = 0');
    }

    public static function list(int $limit, int $offset): array
    {
        return Database::all('SELECT * FROM messages ORDER BY is_read, created_at DESC LIMIT ? OFFSET ?', [$limit, $offset]);
    }

    public static function markRead(int $id): void
    {
        Database::exec('UPDATE messages SET is_read = 1 WHERE id = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Database::exec('DELETE FROM messages WHERE id = ?', [$id]);
    }
}
