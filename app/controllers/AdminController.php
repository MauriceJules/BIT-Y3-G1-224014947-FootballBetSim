<?php
final class AdminController extends Controller
{
    public function __construct()
    {
        Auth::requireAdmin();           // every admin route is guarded here
    }

    public function dashboard(): void
    {
        $this->view('admin/dashboard', [
            'title'   => 'Admin',
            'matches' => FootballMatch::search(),
            'stats'   => ['users' => User::count(), 'matches' => FootballMatch::count(), 'predictions' => Prediction::count()],
        ]);
    }

    // ---- matches: CREATE / READ / UPDATE / DELETE -------------------------
    public function createMatch(): void
    {
        $this->view('admin/match_form', ['title' => 'Add match', 'match' => null, 'errors' => [], 'old' => []]);
    }

    /** Validate the match form; returns [errors, cleanValues]. */
    private function validateMatch(): array
    {
        $home = $this->post('home_team');
        $away = $this->post('away_team');
        $date = $this->post('match_date');
        $hs = $this->post('home_score');
        $as = $this->post('away_score');
        $errors = array_filter([
            'home_team'  => Validator::team($home, 'Home team'),
            'away_team'  => Validator::team($away, 'Away team'),
            'match_date' => Validator::dateTime($date),
        ]);
        if (!isset($errors['away_team']) && !isset($errors['home_team']) && mb_strtolower($home) === mb_strtolower($away)) {
            $errors['away_team'] = 'Home and away teams must be different.';
        }
        return [$errors, compact('home', 'away', 'date', 'hs', 'as')];
    }

    public function storeMatch(): void
    {
        [$errors, $v] = $this->validateMatch();
        if ($errors) {
            $this->view('admin/match_form', ['title' => 'Add match', 'match' => null, 'errors' => $errors, 'old' => $v], 422);
            return;
        }
        FootballMatch::create($v['home'], $v['away'], Validator::toDateTime($v['date']));
        flash('Match added.');
        $this->redirect('/admin');
    }

    public function editMatch(int $id): void
    {
        $match = FootballMatch::find($id);
        if (!$match) { (new ErrorController())->notFound(); return; }
        $this->view('admin/match_form', ['title' => 'Edit match', 'match' => $match, 'errors' => [], 'old' => []]);
    }

    /** UPDATE details; both scores filled => finished + points awarded; both blank => back to scheduled. */
    public function updateMatch(int $id): void
    {
        $match = FootballMatch::find($id);
        if (!$match) { (new ErrorController())->notFound(); return; }
        [$errors, $v] = $this->validateMatch();
        $hasScores = $v['hs'] !== '' || $v['as'] !== '';
        if ($hasScores) {
            if ($e = Validator::score($v['hs'], 'Home score')) { $errors['home_score'] = $e; }
            if ($e = Validator::score($v['as'], 'Away score')) { $errors['away_score'] = $e; }
        }
        if ($errors) {
            $this->view('admin/match_form', ['title' => 'Edit match', 'match' => $match, 'errors' => $errors, 'old' => $v], 422);
            return;
        }
        FootballMatch::update($id, $v['home'], $v['away'], Validator::toDateTime($v['date']));
        if ($hasScores) {
            $n = FootballMatch::applyResult($id, (int) $v['hs'], (int) $v['as']);
            flash("Match updated. Result recorded — $n correct prediction(s) awarded points.");
        } else {
            if ($match['status'] === 'finished') { FootballMatch::clearResult($id); }
            flash('Match updated.');
        }
        $this->redirect('/admin');
    }

    /** Quick result entry from the dashboard table. */
    public function saveResult(int $id): void
    {
        $match = FootballMatch::find($id);
        if (!$match) { (new ErrorController())->notFound(); return; }
        $hs = $this->post('home_score');
        $as = $this->post('away_score');
        $err = Validator::score($hs, 'Home score') ?? Validator::score($as, 'Away score');
        if ($err) {
            flash($err, 'danger');
            $this->redirect('/admin');
        }
        $n = FootballMatch::applyResult($id, (int) $hs, (int) $as);
        flash("Result saved ($hs–$as, " . outcome_label(outcome_from_score((int) $hs, (int) $as)) . "). $n correct prediction(s) awarded " . config('points_correct') . ' pts each.');
        $this->redirect('/admin');
    }

    public function deleteMatch(int $id): void
    {
        if (!FootballMatch::find($id)) { (new ErrorController())->notFound(); return; }
        FootballMatch::delete($id);
        flash('Match deleted.');
        $this->redirect('/admin');
    }

    // ---- users --------------------------------------------------------------
    public function users(): void
    {
        $this->view('admin/users', ['title' => 'Users', 'users' => User::all()]);
    }

    public function changeRole(int $id): void
    {
        $role = $this->post('role');
        $target = User::find($id);
        $me = Auth::user();
        if (!$target || !in_array($role, ['user', 'admin'], true)) {
            flash('Invalid request.', 'danger');
        } elseif ($id === (int) $me['user_id']) {
            flash('You cannot change your own role.', 'danger');
        } else {
            User::updateRole($id, $role);
            flash("{$target['username']} is now $role.");
        }
        $this->redirect('/admin/users');
    }

    public function deleteUser(int $id): void
    {
        $target = User::find($id);
        $me = Auth::user();
        if (!$target) {
            flash('User not found.', 'danger');
        } elseif ($id === (int) $me['user_id']) {
            flash('You cannot delete your own account here.', 'danger');
        } elseif ($target['role'] === 'admin' && User::countAdmins() <= 1) {
            flash('Cannot delete the last admin.', 'danger');
        } else {
            User::delete($id);
            flash("User {$target['username']} deleted.");
        }
        $this->redirect('/admin/users');
    }

    // ---- predictions ----------------------------------------------------------
    public function predictions(): void
    {
        $this->view('admin/predictions', ['title' => 'Predictions', 'rows' => Prediction::allDetailed()]);
    }

    public function deletePrediction(int $id): void
    {
        if (Prediction::find($id)) {
            Prediction::delete($id);
            flash('Prediction deleted and leaderboard refreshed.');
        } else {
            flash('Prediction not found.', 'danger');
        }
        $this->redirect('/admin/predictions');
    }

    // ---- leaderboard ----------------------------------------------------------
    public function leaderboard(): void
    {
        $this->view('admin/leaderboard', ['title' => 'Leaderboard admin', 'rows' => Leaderboard::allRows()]);
    }

    public function recalculate(): void
    {
        Leaderboard::recalculate();
        flash('Leaderboard recalculated from all predictions.');
        $this->redirect('/admin/leaderboard');
    }

    public function deleteBoardRow(int $id): void
    {
        Leaderboard::deleteRow($id);
        flash('Leaderboard row removed (use Recalculate to restore it).');
        $this->redirect('/admin/leaderboard');
    }
}
