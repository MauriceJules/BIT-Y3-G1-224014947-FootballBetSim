<?php
declare(strict_types=1);

// PHP built-in server: let it serve real static files (css/js) itself.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

define('APP_PATH', dirname(__DIR__) . '/app');

require APP_PATH . '/core/helpers.php';
date_default_timezone_set(config('timezone', 'UTC'));

spl_autoload_register(static function (string $class): void {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $f = APP_PATH . "/$dir/$class.php";
        if (is_file($f)) {
            require $f;
            return;
        }
    }
});

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; frame-ancestors 'none'");

Auth::start();

$router = new Router();
require APP_PATH . '/routes.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (Throwable $ex) {
    error_log((string) $ex);
    if (config('debug')) {
        http_response_code(500);
        echo '<pre>' . e((string) $ex) . '</pre>';
    } else {
        (new ErrorController())->serverError();
    }
}
