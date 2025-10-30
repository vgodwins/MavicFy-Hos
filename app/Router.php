<?php

namespace App;

use App\Http\Request;
use App\Http\Response;

class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $this->compilePattern($pattern),
            'raw' => $pattern,
            'handler' => $handler
        ];
    }

    private function compilePattern(string $pattern): string
    {
        // Convert /hospitals/{id} to regex
        $regex = preg_replace('#\{[^/]+\}#', '([^/]+)', $pattern);
        return '#^' . $regex . '$#';
    }

    public function dispatch(Request $request): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($request->method)) {
                continue;
            }
            if (preg_match($route['pattern'], $request->path, $matches)) {
                array_shift($matches); // first is full match
                try {
                    $response = call_user_func($route['handler'], $request, ...$matches);
                    if ($response !== null) {
                        Response::json($response);
                    }
                } catch (\Throwable $e) {
                    Response::error('Unhandled error', 500, ['message' => $e->getMessage()]);
                }
                return;
            }
        }
        Response::error('Not Found', 404);
    }
}

