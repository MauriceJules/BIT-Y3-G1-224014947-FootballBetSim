<?php
/** CSRF protection: per-session token, checked on every POST request. */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    /** Accepts the token from a form field or from the X-CSRF-Token header (Fetch/AJAX). */
    public static function verify(): bool
    {
        $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $real = $_SESSION['csrf'] ?? '';
        return is_string($sent) && $sent !== '' && $real !== '' && hash_equals($real, $sent);
    }
}
