<?php

declare(strict_types=1);

namespace ANC\Http;

/**
 * Minimal route table.
 *
 * Patterns may contain {placeholders}, which are passed to the handler as an
 * associative array:  $router->get('/patients/{id}', fn($req, $args) => ...);
 */
final class Router
{
    /** @var array<int,array{method:string,regex:string,keys:array<int,string>,handler:callable}> */
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function add(string $method, string $pattern, callable $handler): void
    {
        $keys = [];
        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $m) use (&$keys): string {
                $keys[] = $m[1];

                return '([^/]+)';
            },
            $pattern
        );

        $this->routes[] = [
            'method'  => $method,
            'regex'   => '#^' . $regex . '$#',
            'keys'    => $keys,
            'handler' => $handler,
        ];
    }

    /** Match and run; returns whatever the handler returns. */
    public function dispatch(Request $request): mixed
    {
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $m)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $request->method) {
                continue;
            }

            array_shift($m);
            $args = array_combine($route['keys'], array_map('urldecode', $m)) ?: [];

            return ($route['handler'])($request, $args);
        }

        throw new ApiException(
            $pathMatched
                ? sprintf('Method %s is not allowed for %s.', $request->method, $request->path)
                : sprintf('No API route matches %s.', $request->path),
            $pathMatched ? 405 : 404
        );
    }
}
