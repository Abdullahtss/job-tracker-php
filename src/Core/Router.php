<?php
declare(strict_types=1);

namespace App\Core;

/** Maps an HTTP method and path to a controller action. Path parts like {id} become arguments. */
final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, callable $action): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $pattern) . '$#';
        $this->routes[] = [strtoupper($method), $regex, $action];
    }

    public function dispatch(string $method, string $path): Response
    {
        $path = rtrim(parse_url($path, PHP_URL_PATH) ?: '/', '/') ?: '/';
        $pathMatched = false;
        foreach ($this->routes as [$routeMethod, $regex, $action]) {
            if (!preg_match($regex, $path, $match)) {
                continue;
            }
            $pathMatched = true;
            if ($routeMethod === strtoupper($method)) {
                $args = array_map('intval', array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY));
                return $action(...$args);
            }
        }
        return $pathMatched ? Response::json(['error' => 'Method not allowed'], 405)
                            : Response::json(['error' => 'Not found'], 404);
    }
}
