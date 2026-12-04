<?php

declare(strict_types=1);

namespace App\Http;

final class Router
{
    /** @var array<string, array<string, callable(): void>> */
    private array $routes = ['GET' => [], 'POST' => []];
    public function get(string $key, callable $handler): void
    {
        $this->register('GET', $key, $handler);
    }
    public function post(string $key, callable $handler): void
    {
        $this->register('POST', $key, $handler);
    }
    public function dispatch(string $method, string $key): bool
    {
        $method = strtoupper($method);
        if (!isset($this->routes[$method][$key])) {
            return false;
        }
        ($this->routes[$method][$key])();
        return true;
    }
    private function register(string $method, string $key, callable $handler): void
    {
        if ($key === '' || isset($this->routes[$method][$key])) {
            throw new \InvalidArgumentException('Route key must be unique and non-empty.');
        }
        $this->routes[$method][$key] = $handler;
    }
}
