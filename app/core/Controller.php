<?php
/** Base controller: rendering, JSON output, redirects, input helpers. */
abstract class Controller
{
    protected function view(string $name, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $data['title'] = $data['title'] ?? 'Football Betting Simulation';
        extract($data, EXTR_SKIP);
        ob_start();
        require APP_PATH . '/views/' . $name . '.php';
        $content = ob_get_clean();
        require APP_PATH . '/views/layout.php';
    }

    protected function json($payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . url($path));
        exit;
    }

    /** Trimmed string from POST (arrays are ignored to avoid type juggling). */
    protected function post(string $key): string
    {
        $v = $_POST[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    protected function query(string $key): string
    {
        $v = $_GET[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    }
}
