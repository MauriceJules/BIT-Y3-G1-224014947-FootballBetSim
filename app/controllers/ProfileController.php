<?php
final class ProfileController extends Controller
{
    public function show(): void
    {
        Auth::requireLogin();
        $this->view('profile/show', ['title' => 'My profile', 'errors' => [], 'old' => []]);
    }

    /** UPDATE username / email / (optional) password. Current password required. */
    public function update(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $id = (int) $user['user_id'];
        $username = $this->post('username');
        $email = strtolower($this->post('email'));
        $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';

        $errors = array_filter([
            'username' => Validator::username($username),
            'email'    => Validator::email($email),
        ]);
        if (!isset($errors['username']) && User::usernameTaken($username, $id)) { $errors['username'] = 'That username is already taken.'; }
        if (!isset($errors['email']) && User::emailTaken($email, $id))          { $errors['email'] = 'That email is already registered.'; }
        if ($new !== '' && ($e = Validator::password($new)))                     { $errors['new_password'] = $e; }
        if (!password_verify($current, $user['password_hash']))                  { $errors['current_password'] = 'Current password is incorrect.'; }

        if ($errors) {
            $this->view('profile/show', ['title' => 'My profile', 'errors' => $errors, 'old' => compact('username', 'email')], 422);
            return;
        }
        User::updateProfile($id, $username, $email);
        if ($new !== '') { User::updatePassword($id, $new); }
        flash('Profile updated.');
        $this->redirect('/profile');
    }

    /** DELETE own account (cascades predictions + leaderboard row). */
    public function destroy(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $pw = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        if ($user['role'] === 'admin') {
            flash('Admin accounts cannot be deleted here.', 'danger');
            $this->redirect('/profile');
        }
        if (!password_verify($pw, $user['password_hash'])) {
            flash('Password incorrect — account not deleted.', 'danger');
            $this->redirect('/profile');
        }
        User::delete((int) $user['user_id']);
        Auth::logout();
        Auth::start();
        flash('Your account has been deleted.', 'info');
        $this->redirect('/');
    }
}
