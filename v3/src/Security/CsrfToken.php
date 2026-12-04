<?php

declare(strict_types=1);

namespace App\Security;

final class CsrfToken
{
    public static function issue(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    public static function validate(?string $submittedToken): bool
    {
        $sessionToken = $_SESSION['_csrf'] ?? '';

        return is_string($submittedToken)
            && is_string($sessionToken)
            && $sessionToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }

    public static function invalidate(): void
    {
        unset($_SESSION['_csrf']);
    }
}
