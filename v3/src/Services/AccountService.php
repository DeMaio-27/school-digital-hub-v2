<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ApiTokenRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\TeacherClassRepository;
use App\Repositories\UserRepository;
use DomainException;
use PDO;

final class AccountService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly UserRepository $users,
        private readonly ApiTokenRepository $tokens,
        private readonly TeacherClassRepository $assignments,
        private readonly AuditLogRepository $auditLog
    ) {}
    /** @param array<string, mixed> $actor
     *  @param array<string, mixed> $input
     */
    public function create(array $actor, array $input): int
    {
        $this->assertAdministrator($actor);
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            throw new DomainException('Inserisci un indirizzo email valido.');
        }
        if ($this->users->findByEmail($email) !== null) {
            throw new DomainException('Esiste già un account con questa email.');
        }
        $role = (string) ($input['role'] ?? '');
        if (!in_array($role, ['student', 'teacher', 'admin'], true)) {
            throw new DomainException("Ruolo dell'account non valido.");
        }
        $password = (string) ($input['password'] ?? '');
        if (strlen($password) < 12) {
            throw new DomainException('La password iniziale deve avere almeno 12 caratteri.');
        }
        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName = trim((string) ($input['last_name'] ?? ''));
        if ($firstName === '' || $lastName === '') {
            throw new DomainException('Nome e cognome sono obbligatori.');
        }
        if (mb_strlen($firstName) > 80 || mb_strlen($lastName) > 80) {
            throw new DomainException('Nome e cognome possono avere al massimo 80 caratteri.');
        }
        $className = trim((string) ($input['class_name'] ?? ''));
        if (mb_strlen($className) > 30) {
            throw new DomainException('Il nome della classe può avere al massimo 30 caratteri.');
        }
        if ($role === 'student' && $className === '') {
            throw new DomainException('Per gli studenti la classe è obbligatoria.');
        }
        $this->pdo->beginTransaction();
        try {
            $id = $this->users->create([
                'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'first_name' => $firstName, 'last_name' => $lastName, 'role' => $role,
                'class_name' => $role === 'student' ? $className : null, 'active' => 1,
            ]);
            if ($role === 'teacher' && $className !== '') {
                $this->assignments->assign($id, $className);
            }
            $this->auditLog->record((int) $actor['id'], 'account.created', 'user', $id, ['role' => $role]);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $id;
    }
    /** @param array<string, mixed> $actor */
    public function assignTeacherToClass(array $actor, int $teacherId, string $className): void
    {
        $this->assertAdministrator($actor);
        $teacher = $this->users->findById($teacherId);
        $className = trim($className);
        if ($teacher === null || $teacher['role'] !== 'teacher' || $className === '' || mb_strlen($className) > 30) {
            throw new DomainException('Seleziona un docente e una classe validi.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->assignments->assign($teacherId, $className);
            $this->auditLog->record((int) $actor['id'], 'teacher.class_assigned', 'user', $teacherId, ['class_name' => $className]);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
    /** @param array<string, mixed> $actor */
    public function changePassword(array $actor, string $currentPassword, string $newPassword): void
    {
        $userId = (int) ($actor['id'] ?? 0);
        $currentHash = $this->users->findPasswordHash($userId);
        if ($currentHash === null || !password_verify($currentPassword, $currentHash)) {
            throw new DomainException('La password attuale non è corretta.');
        }
        if (strlen($newPassword) < 12) {
            throw new DomainException('La nuova password deve avere almeno 12 caratteri.');
        }
        if (password_verify($newPassword, $currentHash)) {
            throw new DomainException('Scegli una password diversa da quella attuale.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->users->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
            $this->auditLog->record($userId, 'account.password_changed', 'user', $userId);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
    /** @param array<string, mixed> $actor */
    public function setActive(array $actor, int $targetUserId, bool $active): void
    {
        $this->assertAdministrator($actor);
        if ($targetUserId === (int) ($actor['id'] ?? 0)) {
            throw new DomainException('Non puoi disattivare il tuo account.');
        }
        $target = $this->users->findById($targetUserId);
        if ($target === null) {
            throw new DomainException('Account non trovato.');
        }
        if ((int) $target['active'] === (int) $active) {
            return;
        }
        if (!$active && $target['role'] === 'admin' && $this->users->countActiveAdministrators() <= 1) {
            throw new DomainException("Non puoi disattivare l'ultimo amministratore attivo.");
        }
        $this->pdo->beginTransaction();
        try {
            $this->users->setActive($targetUserId, $active);
            $revokedTokens = $active ? 0 : $this->tokens->revokeForUser($targetUserId);
            $this->auditLog->record(
                (int) $actor['id'],
                $active ? 'account.activated' : 'account.deactivated',
                'user',
                $targetUserId,
                ['revoked_tokens' => $revokedTokens]
            );
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
    /** @param array<string, mixed> $actor */
    public function revokeApiToken(array $actor, int $tokenId): void
    {
        $this->assertAdministrator($actor);
        $token = $this->tokens->findById($tokenId);
        if ($token === null) {
            throw new DomainException('Token API non trovato.');
        }
        if ($token['revoked_at'] !== null) {
            throw new DomainException('Il token API è già stato revocato.');
        }
        $this->pdo->beginTransaction();
        try {
            if (!$this->tokens->revoke($tokenId)) {
                throw new DomainException('Impossibile revocare il token API.');
            }
            $this->auditLog->record(
                (int) $actor['id'],
                'api_token.revoked',
                'api_token',
                $tokenId,
                ['user_id' => (int) $token['user_id'], 'name' => $token['name']]
            );
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
    /** @param array<string, mixed> $actor */
    private function assertAdministrator(array $actor): void
    {
        if (($actor['role'] ?? null) !== 'admin') {
            throw new DomainException('Servono i permessi di amministratore.');
        }
    }
}
