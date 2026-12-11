<?php
final class AuthController extends Controller
{
    public function showRegister(): void
    {
        if (Auth::check()) { $this->redirect('/'); }
        $this->view('auth/register', ['title' => 'Create account', 'errors' => [], 'old' => []]);
    }

    public function register(): void
    {
        if (Auth::check()) { $this->redirect('/'); }
        $username = $this->post('username');
        $email    = strtolower($this->post('email'));
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';
        $password = is_string($password) ? $password : '';
        $confirm  = is_string($confirm) ? $confirm : '';

        $errors = array_filter([
            'username' => Validator::username($username),
            'email'    => Validator::email($email),
            'password' => Validator::password($password),
        ]);
        if (!isset($errors['username']) && User::usernameTaken($username)) { $errors['username'] = 'That username is already taken.'; }
        if (!isset($errors['email']) && User::emailTaken($email))          { $errors['email'] = 'That email is already registered.'; }
        if (!isset($errors['password']) && $password !== $confirm)         { $errors['password_confirm'] = 'Passwords do not match.'; }

        if ($errors) {
            $this->view('auth/register', ['title' => 'Create account', 'errors' => $errors, 'old' => compact('username', 'email')], 422);
            return;
        }
        $id = User::create($username, $email, $password);
        Auth::login(User::find($id));
        flash('Account created — make your first prediction!');
        $this->redirect('/');
    }

    public function showLogin(): void
    {
        if (Auth::check()) { $this->redirect('/'); }
        $this->view('auth/login', ['title' => 'Log in', 'error' => null, 'old' => []]);
    }

    public function login(): void
    {
        $username = $this->post('username');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        // Simple brute-force throttle: 5 failures => 60 s lockout (per session).
        $lockUntil = $_SESSION['login_lock'] ?? 0;
        if ($lockUntil > time()) {
            $this->view('auth/login', ['title' => 'Log in', 'error' => 'Too many failed attempts. Try again in a minute.', 'old' => compact('username')], 429);
            return;
        }

        $u = User::findByUsername($username);
        // Always run password_verify (against a dummy hash if no user) to keep timing similar.
        $hash = $u['password_hash'] ?? '$2y$10$cFvqhGEUoX2kloayZTziMeSLVdflEZlpL6OTVQcKp3h.7vLVjQn.u';
        if ($u && password_verify($password, $hash)) {
            unset($_SESSION['login_fail'], $_SESSION['login_lock']);
            Auth::login($u);
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                User::updatePassword((int) $u['user_id'], $password);
            }
            flash('Welcome back, ' . $u['username'] . '!');
            $this->redirect($u['role'] === 'admin' ? '/admin' : '/');
        }
        $_SESSION['login_fail'] = ($_SESSION['login_fail'] ?? 0) + 1;
        if ($_SESSION['login_fail'] >= 5) {
            $_SESSION['login_lock'] = time() + 60;
            $_SESSION['login_fail'] = 0;
        }
        $this->view('auth/login', ['title' => 'Log in', 'error' => 'Invalid username or password.', 'old' => compact('username')], 401);
    }

    public function logout(): void
    {
        Auth::logout();
        Auth::start();               // fresh session so a flash message can be shown
        flash('You have been logged out.', 'info');
        $this->redirect('/');
    }
}
