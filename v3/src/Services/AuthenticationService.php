<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;

final class AuthenticationService
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    /** @return array<string, mixed>|null */
    public function authenticate(string $email, string $password): ?array
    {
        $email = strtolower(trim($email));
        $user = $this->users->findForAuthentication($email);

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            return null;
        }

        $this->users->updateLastLogin((int) $user['id']);
        unset($user['password_hash']);

        return $user;
    }
}
