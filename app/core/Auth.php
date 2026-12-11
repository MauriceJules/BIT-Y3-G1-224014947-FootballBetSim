<?php
/** Session-based authentication and role checks. */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function start(): void
    {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_name('FBSIMSESSID');
        session_start();
    }

    /** Current user is re-read from the DB each request so role changes/deletions apply at once. */
    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['user_id'] ?? null;
            if ($id) {
                self::$user = User::find((int) $id);
                if (!self::$user) {
                    unset($_SESSION['user_id']);
                }
            }
        }
        return self::$user;
    }

    public static function check(): bool   { return self::user() !== null; }
    public static function isAdmin(): bool { return (self::user()['role'] ?? '') === 'admin'; }

    public static function login(array $user): void
    {
        session_regenerate_id(true);          // prevents session fixation
        $_SESSION['user_id'] = (int) $user['user_id'];
        self::$user = $user;
        self::$loaded = true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$user = null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('Please log in to continue.', 'warning');
            header('Location: ' . url('login'));
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            http_response_code(403);
            (new ErrorController())->forbidden();
            exit;
        }
    }
}
