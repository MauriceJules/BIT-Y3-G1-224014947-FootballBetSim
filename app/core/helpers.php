<?php
/** Global helper functions used by controllers and views. */

function config(string $key, $default = null)
{
    static $cfg = null;
    $cfg ??= require APP_PATH . '/config/config.php';
    $v = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) {
            return $default;
        }
        $v = $v[$part];
    }
    return $v;
}

/** XSS protection: every value printed in a view goes through e(). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    return ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function outcome_label(?string $o): string
{
    return ['home' => 'Home win', 'draw' => 'Draw', 'away' => 'Away win'][$o] ?? '—';
}

function outcome_from_score(int $home, int $away): string
{
    return $home > $away ? 'home' : ($away > $home ? 'away' : 'draw');
}
