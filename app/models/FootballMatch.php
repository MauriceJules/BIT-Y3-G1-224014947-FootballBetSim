<?php
/** "Match" is a reserved word in PHP 8, hence FootballMatch. */
final class FootballMatch
{
    private static function db(): PDO { return Database::pdo(); }

    public static function find(int $id): ?array
    {
        $s = self::db()->prepare('SELECT * FROM matches WHERE match_id = :id');
        $s->execute(['id' => $id]);
        return $s->fetch() ?: null;
    }

    /** True while predictions are still allowed. */
    public static function isOpen(array $m): bool
    {
        return $m['status'] === 'scheduled' && $m['match_date'] > now();
    }

    /**
     * READ/search: optional text filter on team names and status filter,
     * plus the logged-in user's own prediction for each match.
     */
    public static function search(string $q = '', string $status = '', int $userId = 0): array
    {
        $sql = 'SELECT m.*, p.prediction_id, p.predicted_outcome AS my_prediction, p.points AS my_points
                FROM matches m
                LEFT JOIN predictions p ON p.match_id = m.match_id AND p.user_id = :uid
                WHERE 1=1';
        $args = ['uid' => $userId];
        if ($q !== '') {
            $sql .= " AND (m.home_team LIKE :q1 ESCAPE '!' OR m.away_team LIKE :q2 ESCAPE '!')";
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $args['q1'] = $args['q2'] = $like;
        }
        if (in_array($status, ['scheduled', 'finished'], true)) {
            $sql .= ' AND m.status = :st';
            $args['st'] = $status;
        }
        $sql .= " ORDER BY m.status ASC, IF(m.status = 'scheduled', m.match_date, NULL) ASC, m.match_date DESC LIMIT 100";
        $s = self::db()->prepare($sql);
        $s->execute($args);
        return $s->fetchAll();
    }

    public static function create(string $home, string $away, string $date): int
    {
        $s = self::db()->prepare('INSERT INTO matches (home_team, away_team, match_date) VALUES (:h, :a, :d)');
        $s->execute(['h' => $home, 'a' => $away, 'd' => $date]);
        return (int) self::db()->lastInsertId();
    }

    public static function update(int $id, string $home, string $away, string $date): void
    {
        $s = self::db()->prepare('UPDATE matches SET home_team = :h, away_team = :a, match_date = :d WHERE match_id = :id');
        $s->execute(['h' => $home, 'a' => $away, 'd' => $date, 'id' => $id]);
    }

    public static function delete(int $id): void
    {
        $s = self::db()->prepare('DELETE FROM matches WHERE match_id = :id');
        $s->execute(['id' => $id]);
        Leaderboard::recalculate();            // predictions cascaded away -> totals change
    }

    /** Record (or correct) a result: awards points to every prediction and refreshes the leaderboard. */
    public static function applyResult(int $id, int $home, int $away): int
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $s = $pdo->prepare("UPDATE matches SET home_score = :h, away_score = :a, status = 'finished' WHERE match_id = :id");
            $s->execute(['h' => $home, 'a' => $away, 'id' => $id]);
            $s = $pdo->prepare('UPDATE predictions SET points = IF(predicted_outcome = :o, :pts, 0) WHERE match_id = :id');
            $s->execute(['o' => outcome_from_score($home, $away), 'pts' => (int) config('points_correct'), 'id' => $id]);
            Leaderboard::recalculate();
            $c = $pdo->prepare('SELECT COUNT(*) FROM predictions WHERE match_id = :id AND points > 0');
            $c->execute(['id' => $id]);
            $winners = (int) $c->fetchColumn();
            $pdo->commit();
            return $winners;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Un-finish a match (admin correction): clears score and points. */
    public static function clearResult(int $id): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $s = $pdo->prepare("UPDATE matches SET home_score = NULL, away_score = NULL, status = 'scheduled' WHERE match_id = :id");
            $s->execute(['id' => $id]);
            $s = $pdo->prepare('UPDATE predictions SET points = 0 WHERE match_id = :id');
            $s->execute(['id' => $id]);
            Leaderboard::recalculate();
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function count(): int
    {
        return (int) self::db()->query('SELECT COUNT(*) FROM matches')->fetchColumn();
    }
}
