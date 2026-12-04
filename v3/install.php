<?php

declare(strict_types=1);

/**
 * Run only from the command line: php install.php
 *
 * Creates the schema and bootstraps the first administrator from environment
 * variables. Optional demo teacher/student accounts are created only when
 * SDH_SEED_DEMO_USERS=1 is explicitly supplied (for local demos and CI).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$configFile = __DIR__ . '/config.local.php';
$configPath = is_file($configFile) ? $configFile : __DIR__ . '/config.php';
$config = require $configPath;

try {
    $pdo = new PDO(
        "mysql:host={$config['db_host']};charset=utf8mb4",
        $config['db_user'],
        $config['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $database = (string) preg_replace('/[^a-zA-Z0-9_]/', '', (string) $config['db_name']);
    if ($database === '') {
        throw new RuntimeException('Invalid database name.');
    }

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$database}`");

    $schema = file_get_contents(__DIR__ . '/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Unable to read schema.sql.');
    }

    foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
        $pdo->exec($statement);
    }

    $administratorCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'admin'"
    )->fetchColumn();
    $activeAdministratorCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1"
    )->fetchColumn();

    if ($administratorCount === 0) {
        $email = strtolower(trim((string) getenv('SDH_ADMIN_EMAIL')));
        $password = (string) getenv('SDH_ADMIN_PASSWORD');
        $firstName = trim((string) (getenv('SDH_ADMIN_FIRST_NAME') ?: 'School'));
        $lastName = trim((string) (getenv('SDH_ADMIN_LAST_NAME') ?: 'Administrator'));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Set SDH_ADMIN_EMAIL to a valid email address before first installation.');
        }
        if (strlen($password) < 16) {
            throw new RuntimeException('SDH_ADMIN_PASSWORD must contain at least 16 characters.');
        }
        if ($firstName === '' || $lastName === '') {
            throw new RuntimeException('Administrator first and last names are required.');
        }

        $createAdministrator = $pdo->prepare(
            'INSERT INTO users (email, password_hash, first_name, last_name, role, active)
             VALUES (:email, :password_hash, :first_name, :last_name, :role, 1)'
        );
        $createAdministrator->execute([
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'role' => 'admin',
        ]);
        $activeAdministratorCount = 1;
        fwrite(STDOUT, "Initial administrator created: {$email}\n");
    } elseif ($activeAdministratorCount === 0) {
        throw new RuntimeException(
            'No active administrator exists. Restore access through the documented database recovery procedure.'
        );
    } else {
        fwrite(STDOUT, "An administrator account already exists; no credentials were changed.\n");
    }

    if (getenv('SDH_SEED_DEMO_USERS') === '1') {
        $demoUsers = [
            [
                'teacher@school.local',
                'ChangeMe_Teacher_2026!',
                'Anna',
                'Verdi',
                'teacher',
                null,
            ],
            [
                'student@school.local',
                'ChangeMe_Student_2026!',
                'Luca',
                'Rossi',
                'student',
                '3A',
            ],
        ];

        $insertDemoUser = $pdo->prepare(
            'INSERT INTO users (email, password_hash, first_name, last_name, role, class_name)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE email = email'
        );
        foreach ($demoUsers as $demoUser) {
            $insertDemoUser->execute([
                $demoUser[0],
                password_hash($demoUser[1], PASSWORD_DEFAULT),
                $demoUser[2],
                $demoUser[3],
                $demoUser[4],
                $demoUser[5],
            ]);
        }
        fwrite(STDOUT, "Opt-in demo teacher/student accounts created or retained.\n");
    }

    $subjects = ['Matematica', 'Italiano', 'Inglese', 'Informatica', 'Storia'];
    $insertSubject = $pdo->prepare('INSERT IGNORE INTO subjects (name) VALUES (?)');
    foreach ($subjects as $subject) {
        $insertSubject->execute([$subject]);
    }

    fwrite(STDOUT, "Schema installation complete. Apply incremental migrations with php bin/migrate.php.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Installation failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
