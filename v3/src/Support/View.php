<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use Throwable;

final class View
{
    public function __construct(private readonly string $basePath) {}
    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = []): string
    {
        if (preg_match('/^[a-z0-9_\/-]+$/', $template) !== 1 || str_contains($template, '..')) {
            throw new InvalidArgumentException('Invalid view name.');
        }
        $file = rtrim($this->basePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $template . '.php';
        if (!is_file($file)) {
            throw new InvalidArgumentException('View not found: ' . $template);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
            return (string) ob_get_clean();
        } catch (Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
    }
}
