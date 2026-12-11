<?php
final class Leaderboard
{
    private static function db(): PDO { return Database::pdo(); }

    /** CREATE: a zero-point row for a new user. */
    public static function createRow(int $userId): void
    {
        $s = self::db()->prepare('INSERT IGNORE INTO leaderboard (user_id, total_points, updated_at) VALUES (:u, 0, :t)');
        $s->execute(['u' => $userId, 't' => now()]);
    }

    /** READ: public ranking (players only), ties share a rank. */
    public static function ranking(): array
    {
        $rows = self::db()->query(
            "SELECT u.username, l.total_points, l.updated_at,
                    (SELECT COUNT(*) FROM predictions p WHERE p.user_id = u.user_id AND p.points > 0) AS correct,
                    (SELECT COUNT(*) FROM predictions p JOIN matches m ON m.match_id = p.match_id
                      WHERE p.user_id = u.user_id AND m.status = 'finished') AS settled
             FROM leaderboard l JOIN users u ON u.user_id = l.user_id
             WHERE u.role = 'user'
             ORDER BY l.total_points DESC, u.username ASC"
        )->fetchAll();
        $rank = 0; $prev = null;
        foreach ($rows as $i => &$r) {
            if ($r['total_points'] !== $prev) { $rank = $i + 1; $prev = $r['total_points']; }
            $r['rank'] = $rank;
        }
        return $rows;
    }

    /** READ (admin): raw rows. */
    public static function allRows(): array
    {
        return self::db()->query(
            'SELECT l.board_id, l.user_id, l.total_points, l.updated_at, u.username
             FROM leaderboard l JOIN users u ON u.user_id = l.user_id ORDER BY l.total_points DESC, u.username'
        )->fetchAll();
    }

    /** UPDATE: recreate missing rows and recompute every total from predictions. */
    public static function recalculate(): void
    {
        $pdo = self::db();
        $t = now();
        $s = $pdo->prepare('INSERT INTO leaderboard (user_id, total_points, updated_at)
                            SELECT user_id, 0, :t FROM users WHERE user_id NOT IN (SELECT user_id FROM leaderboard)');
        $s->execute(['t' => $t]);
        $s = $pdo->prepare('UPDATE leaderboard l SET
                              l.total_points = COALESCE((SELECT SUM(p.points) FROM predictions p WHERE p.user_id = l.user_id), 0),
                              l.updated_at = :t');
        $s->execute(['t' => $t]);
    }

    /** DELETE: remove one row (player disappears from the board until the next recalculation). */
    public static function deleteRow(int $boardId): void
    {
        $s = self::db()->prepare('DELETE FROM leaderboard WHERE board_id = :id');
        $s->execute(['id' => $boardId]);
    }
}
