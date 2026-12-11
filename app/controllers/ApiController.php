<?php
/** JSON endpoints used by public/assets/js/app.js (live search, live leaderboard, async predict). */
final class ApiController extends Controller
{
    private function shape(array $m): array
    {
        return [
            'match_id'      => (int) $m['match_id'],
            'home_team'     => $m['home_team'],
            'away_team'     => $m['away_team'],
            'match_date'    => substr($m['match_date'], 0, 16),
            'status'        => $m['status'],
            'home_score'    => $m['home_score'] === null ? null : (int) $m['home_score'],
            'away_score'    => $m['away_score'] === null ? null : (int) $m['away_score'],
            'open'          => FootballMatch::isOpen($m),
            'my_prediction' => $m['my_prediction'] ?? null,
            'my_points'     => isset($m['my_points']) ? (int) $m['my_points'] : null,
        ];
    }

    /** GET /api/matches?q=rayon&status=scheduled */
    public function matches(): void
    {
        $user = Auth::user();
        $rows = FootballMatch::search($this->query('q'), $this->query('status'), (int) ($user['user_id'] ?? 0));
        $this->json([
            'count'   => count($rows),
            'can_predict' => $user !== null && $user['role'] === 'user',
            'matches' => array_map([$this, 'shape'], $rows),
        ]);
    }

    /** GET /api/leaderboard */
    public function leaderboard(): void
    {
        $rows = Leaderboard::ranking();
        $this->json(['leaderboard' => array_map(static fn($r) => [
            'rank' => (int) $r['rank'], 'username' => $r['username'],
            'total_points' => (int) $r['total_points'], 'correct' => (int) $r['correct'], 'settled' => (int) $r['settled'],
        ], $rows)]);
    }

    /** POST /api/predict   body: {"match_id":1,"outcome":"home"}  header: X-CSRF-Token */
    public function predict(): void
    {
        $user = Auth::user();
        if (!$user) { $this->json(['error' => 'Please log in.'], 401); return; }
        if ($user['role'] !== 'user') { $this->json(['error' => 'Admins cannot make predictions.'], 403); return; }

        $body = json_decode(file_get_contents('php://input') ?: '', true);
        $matchId = is_array($body) && isset($body['match_id']) && is_int($body['match_id']) ? $body['match_id'] : 0;
        $outcome = is_array($body) && is_string($body['outcome'] ?? null) ? $body['outcome'] : '';

        $match = $matchId > 0 ? FootballMatch::find($matchId) : null;
        if (!$match)                                              { $this->json(['error' => 'Match not found.'], 404); return; }
        if (!in_array($outcome, ['home', 'draw', 'away'], true))  { $this->json(['error' => 'Invalid outcome.'], 422); return; }
        if (!FootballMatch::isOpen($match))                       { $this->json(['error' => 'Predictions for this match are closed.'], 409); return; }

        Prediction::save($matchId, (int) $user['user_id'], $outcome);
        $this->json(['ok' => true, 'match_id' => $matchId, 'outcome' => $outcome, 'label' => outcome_label($outcome)]);
    }
}
