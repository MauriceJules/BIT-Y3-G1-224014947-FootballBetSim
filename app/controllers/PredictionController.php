<?php
final class PredictionController extends Controller
{
    /** CREATE / UPDATE (non-JS fallback; the same rules apply as in the JSON API). */
    public function save(int $matchId): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $match = FootballMatch::find($matchId);
        $outcome = $this->post('outcome');

        if (!$match) {
            flash('Match not found.', 'danger');
        } elseif ($user['role'] !== 'user') {
            flash('Admins cannot make predictions.', 'warning');
        } elseif (!FootballMatch::isOpen($match)) {
            flash('Predictions for this match are closed.', 'danger');
        } elseif (!in_array($outcome, ['home', 'draw', 'away'], true)) {
            flash('Choose home win, draw or away win.', 'danger');
        } else {
            Prediction::save($matchId, (int) $user['user_id'], $outcome);
            flash("Prediction saved: {$match['home_team']} vs {$match['away_team']} → " . outcome_label($outcome) . '.');
        }
        $this->redirect('/');
    }

    /** READ */
    public function mine(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $rows = Prediction::forUser((int) $user['user_id']);
        $total = array_sum(array_column($rows, 'points'));
        $this->view('predictions/mine', ['title' => 'My predictions', 'rows' => $rows, 'total' => $total]);
    }

    /** DELETE (own prediction, only while the match is still open). */
    public function delete(int $id): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $p = Prediction::find($id);
        $m = $p ? FootballMatch::find((int) $p['match_id']) : null;
        if (!$p || (int) $p['user_id'] !== (int) $user['user_id']) {
            flash('Prediction not found.', 'danger');
        } elseif (!$m || !FootballMatch::isOpen($m)) {
            flash('You can only withdraw a prediction before the match starts.', 'danger');
        } else {
            Prediction::delete($id);
            flash('Prediction withdrawn.');
        }
        $this->redirect('/my-predictions');
    }
}
