<?php
/**
 * Minimal router for clean URLs.
 *   $router->get('jewellery/{category}', [CatalogController::class, 'category']);
 * Placeholders match one path segment ([a-z0-9-]+). Routes are tried in the order they are added.
 */
final class Router
{
    private array $routes = [];

    public function get(string $pattern, $handler): void
    {
        $this->add(['GET', 'HEAD'], $pattern, $handler);
    }

    public function post(string $pattern, $handler): void
    {
        $this->add(['POST'], $pattern, $handler);
    }

    public function add(array $methods, string $pattern, $handler): void
    {
        $pattern = trim($pattern, '/');
        $regex = preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[a-z0-9-]+)', $pattern);
        $this->routes[] = ['methods' => $methods, 'regex' => '#^' . $regex . '$#', 'handler' => $handler];
    }

    /** Path of the current request relative to the site base, without slashes at the ends. */
    public static function currentPath(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = rawurldecode($path);
        $base = base_path();
        if ($base !== '' && strpos($path, $base) === 0) {
            $path = substr($path, strlen($base));
        }
        return trim($path, '/');
    }

    public function dispatch(): void
    {
        $path = self::currentPath();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // one canonical form: no trailing slash
        $raw = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if ($path !== '' && substr($raw, -1) === '/' && $method === 'GET') {
            redirect($path, 301);
        }

        foreach ($this->routes as $route) {
            if (!in_array($method, $route['methods'], true) || !preg_match($route['regex'], $path, $m)) {
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $action] = $handler;
                (new $class())->$action($params);
            } else {
                $handler($params);
            }
            return;
        }
        self::notFound();
    }

    public static function notFound(): void
    {
        // renamed / moved product or category → permanent redirect to the current address
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            try {
                $to = Redirects::resolve(self::currentPath());
            } catch (Throwable $e) {
                $to = null;          // e.g. before the redirects table exists
            }
            if ($to !== null) {
                redirect($to, 301);
            }
        }
        http_response_code(404);
        View::render('pages/404', ['title' => 'Page not found', 'robots' => 'noindex', 'tree' => Catalog::tree()]);
        exit;
    }
}
