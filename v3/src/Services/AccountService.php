<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\AuditLogRepository;
use App\Repositories\UserRepository;
use DomainException;

final class AccountService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AuditLogRepository $auditLog
    ) {
    }

    public function create(array $actor, array $input): int
    {
        if (($actor['role'] ?? null) !== 'admin') {
            throw new DomainException('Only administrators can create accounts.');
        }

        $email = strtolower(trim((string) ($input['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('A valid email address is required.');
        }
        if ($this->users->findByEmail($email) !== null) {
            throw new DomainException('An account with this email already exists.');
        }

        $role = (string) ($input['role'] ?? '');
        if (!in_array($role, ['student', 'teacher', 'admin'], true)) {
            throw new DomainException('Invalid account role.');
        }

        $password = (string) ($input['password'] ?? '');
        if (strlen($password) < 12) {
            throw new DomainException('Initial password must contain at least 12 characters.');
        }

        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName = trim((string) ($input['last_name'] ?? ''));
        if ($firstName === '' || $lastName === '') {
            throw new DomainException('First name and last name are required.');
        }

        $id = $this->users->create([
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'role' => $role,
            'class_name' => $role === 'student' ? trim((string) ($input['class_name'] ?? '')) : null,
            'active' => 1,
        ]);
        $this->auditLog->record((int) $actor['id'], 'account.created', 'user', $id, ['role' => $role]);

        return $id;
    }
}
