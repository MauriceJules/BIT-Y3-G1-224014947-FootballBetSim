<?php
final class User
{
    private static function db(): PDO { return Database::pdo(); }

    public static function find(int $id): ?array
    {
        $s = self::db()->prepare('SELECT user_id, username, email, password_hash, role, created_at FROM users WHERE user_id = :id');
        $s->execute(['id' => $id]);
        return $s->fetch() ?: null;
    }

    public static function findByUsername(string $username): ?array
    {
        $s = self::db()->prepare('SELECT * FROM users WHERE username = :u');
        $s->execute(['u' => $username]);
        return $s->fetch() ?: null;
    }

    public static function usernameTaken(string $username, int $exceptId = 0): bool
    {
        $s = self::db()->prepare('SELECT 1 FROM users WHERE username = :u AND user_id <> :id');
        $s->execute(['u' => $username, 'id' => $exceptId]);
        return (bool) $s->fetchColumn();
    }

    public static function emailTaken(string $email, int $exceptId = 0): bool
    {
        $s = self::db()->prepare('SELECT 1 FROM users WHERE email = :e AND user_id <> :id');
        $s->execute(['e' => $email, 'id' => $exceptId]);
        return (bool) $s->fetchColumn();
    }

    /** CREATE: new account + its leaderboard row, atomically. */
    public static function create(string $username, string $email, string $plainPassword, string $role = 'user'): int
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $s = $pdo->prepare('INSERT INTO users (username, email, password_hash, role, created_at) VALUES (:u, :e, :h, :r, :c)');
            $s->execute(['u' => $username, 'e' => $email, 'h' => password_hash($plainPassword, PASSWORD_DEFAULT), 'r' => $role, 'c' => now()]);
            $id = (int) $pdo->lastInsertId();
            Leaderboard::createRow($id);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function updateProfile(int $id, string $username, string $email): void
    {
        $s = self::db()->prepare('UPDATE users SET username = :u, email = :e WHERE user_id = :id');
        $s->execute(['u' => $username, 'e' => $email, 'id' => $id]);
    }

    public static function updatePassword(int $id, string $plain): void
    {
        $s = self::db()->prepare('UPDATE users SET password_hash = :h WHERE user_id = :id');
        $s->execute(['h' => password_hash($plain, PASSWORD_DEFAULT), 'id' => $id]);
    }

    public static function updateRole(int $id, string $role): void
    {
        $s = self::db()->prepare('UPDATE users SET role = :r WHERE user_id = :id');
        $s->execute(['r' => $role, 'id' => $id]);
    }

    public static function delete(int $id): void
    {
        $s = self::db()->prepare('DELETE FROM users WHERE user_id = :id');   // FK cascades predictions + leaderboard
        $s->execute(['id' => $id]);
    }

    public static function countAdmins(): int
    {
        return (int) self::db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    }

    public static function all(): array
    {
        return self::db()->query(
            'SELECT u.user_id, u.username, u.email, u.role, u.created_at,
                    (SELECT COUNT(*) FROM predictions p WHERE p.user_id = u.user_id) AS prediction_count
             FROM users u ORDER BY u.user_id'
        )->fetchAll();
    }

    public static function count(): int
    {
        return (int) self::db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
}
