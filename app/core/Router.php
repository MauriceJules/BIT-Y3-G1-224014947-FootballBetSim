<?php
/** Tiny front-controller router: "METHOD /path/{id}" => Controller@method. */
final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, string $handler): void
    {
        $regex = '#^' . preg_replace('#\{[a-z_]+\}#', '(\d+)', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $handler];
    }

    public function get(string $p, string $h): void  { $this->add('GET', $p, $h); }
    public function post(string $p, string $h): void { $this->add('POST', $p, $h); }

    public function dispatch(string $method, string $uri): void
    {
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
        $base = base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');
        if (str_starts_with($path, '/index.php')) {
            $path = '/' . ltrim(substr($path, strlen('/index.php')), '/');
        }

        $pathExists = false;
        foreach ($this->routes as [$m, $regex, $handler]) {
            if (preg_match($regex, $path, $matches)) {
                $pathExists = true;
                if ($m !== $method) {
                    continue;
                }
                // CSRF check for every state-changing request.
                if ($method === 'POST' && !Csrf::verify()) {
                    if (str_starts_with($path, '/api/')) {
                        header('Content-Type: application/json');
                        http_response_code(419);
                        echo json_encode(['error' => 'Invalid or missing CSRF token.']);
                    } else {
                        (new ErrorController())->csrf();
                    }
                    return;
                }
                [$class, $action] = explode('@', $handler);
                (new $class())->$action(...array_map('intval', array_slice($matches, 1)));
                return;
            }
        }
        $ec = new ErrorController();
        $pathExists ? $ec->methodNotAllowed() : $ec->notFound();
    }
}
