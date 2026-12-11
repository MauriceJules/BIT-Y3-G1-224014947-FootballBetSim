<?php
final class Prediction
{
    private static function db(): PDO { return Database::pdo(); }

    public static function find(int $id): ?array
    {
        $s = self::db()->prepare('SELECT * FROM predictions WHERE prediction_id = :id');
        $s->execute(['id' => $id]);
        return $s->fetch() ?: null;
    }

    /** CREATE or UPDATE: one pick per user per match (UNIQUE key). */
    public static function save(int $matchId, int $userId, string $outcome): void
    {
        $s = self::db()->prepare(
            'INSERT INTO predictions (match_id, user_id, predicted_outcome, points, submitted_at)
             VALUES (:m, :u, :o, 0, :t)
             ON DUPLICATE KEY UPDATE predicted_outcome = VALUES(predicted_outcome), submitted_at = VALUES(submitted_at)'
        );
        $s->execute(['m' => $matchId, 'u' => $userId, 'o' => $outcome, 't' => now()]);
    }

    /** READ: a user's predictions with match details. */
    public static function forUser(int $userId): array
    {
        $s = self::db()->prepare(
            'SELECT p.*, m.home_team, m.away_team, m.match_date, m.home_score, m.away_score, m.status
             FROM predictions p JOIN matches m ON m.match_id = p.match_id
             WHERE p.user_id = :u ORDER BY m.match_date DESC'
        );
        $s->execute(['u' => $userId]);
        return $s->fetchAll();
    }

    /** READ (admin): every prediction. */
    public static function allDetailed(): array
    {
        return self::db()->query(
            'SELECT p.*, u.username, m.home_team, m.away_team, m.status
             FROM predictions p
             JOIN users u ON u.user_id = p.user_id
             JOIN matches m ON m.match_id = p.match_id
             ORDER BY p.submitted_at DESC LIMIT 200'
        )->fetchAll();
    }

    public static function delete(int $id): void
    {
        $s = self::db()->prepare('DELETE FROM predictions WHERE prediction_id = :id');
        $s->execute(['id' => $id]);
        Leaderboard::recalculate();
    }

    public static function count(): int
    {
        return (int) self::db()->query('SELECT COUNT(*) FROM predictions')->fetchColumn();
    }
}
