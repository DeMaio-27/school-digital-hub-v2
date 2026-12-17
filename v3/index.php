<?php

declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\AuditController;
use App\Controllers\AuthenticationController;
use App\Controllers\GradeController;
use App\Controllers\NotificationController;
use App\Controllers\SchoolController;
use App\Database\ConnectionFactory;
use App\Http\Router;
use App\Repositories\AuditLogRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\UserRepository;
use App\Security\CsrfToken;
use App\Support\View;

$configFile = __DIR__ . '/config.local.php';
$config = require (is_file($configFile) ? $configFile : __DIR__ . '/config.php');

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');

session_name($config['session_name']);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
header('Cache-Control: no-store, private, max-age=0');
header('Pragma: no-cache');

try {
    $db = ConnectionFactory::create($config);
} catch (Throwable $exception) {
    http_response_code(503);
    exit('Database non disponibile. Verifica v3/config.local.php e avvia v3/install.php.');
}

function h(mixed $value): string
{
    return \App\Support\Html::escape($value);
}

/** Italian label for the role, grade type and attendance values stored in the database. */
function label(mixed $value): string
{
    return match ((string) $value) {
        'student' => 'Studente',
        'teacher' => 'Docente',
        'admin' => 'Amministratore',
        'written' => 'Scritto',
        'oral' => 'Orale',
        'practical' => 'Pratico',
        'present' => 'Presente',
        'absent' => 'Assente',
        'excused' => 'Giustificato',
        default => (string) $value,
    };
}

function csrf(): string
{
    return CsrfToken::issue();
}

function check_csrf(): void
{
    if (!CsrfToken::validate($_POST['_csrf'] ?? null)) {
        http_response_code(419);
        exit('Sessione scaduta. Ricarica la pagina e riprova.');
    }
}

/** @return array<string, mixed>|null */
function current_user(): ?array
{
    return is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : null;
}

/** @return array<string, mixed> */
function require_user(PDO $db): array
{
    $sessionUser = current_user();
    if ($sessionUser === null) {
        header('Location: ?page=login');
        exit;
    }

    $freshUser = (new UserRepository($db))->findById((int) $sessionUser['id']);
    if ($freshUser === null || (int) ($freshUser['active'] ?? 0) !== 1) {
        $_SESSION = [];
        session_destroy();
        header('Location: ?page=login');
        exit;
    }

    $_SESSION['user'] = $freshUser;

    return $freshUser;
}

/**
 * @param list<string> $roles
 * @return array<string, mixed>
 */
function require_role(PDO $db, array $roles): array
{
    $user = require_user($db);
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Permessi insufficienti.');
    }

    return $user;
}

function go(string $page = 'home'): never
{
    header('Location: ?page=' . rawurlencode($page));
    exit;
}

function flash(string $message): void
{
    $_SESSION['_flash'] = $message;
}

function consume_flash(): ?string
{
    $message = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);

    return is_string($message) ? $message : null;
}

$view = new View(__DIR__ . '/views');
$error = '';

/** @param array<string, mixed> $data */
$render = static function (string $page, string $title, array $data = []) use ($view, &$error): void {
    $content = $view->render('pages/' . $page, $data);
    echo $view->render('layouts/app', [
        'title' => $title,
        'content' => $content,
        'user' => current_user(),
        'flash' => consume_flash(),
        'error' => $data['error'] ?? $error,
    ]);
};

$router = new Router();

$router->post('login', static function () use ($db): void {
    $user = (new AuthenticationController($db))->authenticate(
        (string) ($_POST['email'] ?? ''),
        (string) ($_POST['password'] ?? '')
    );

    if ($user === null) {
        throw new RuntimeException('Credenziali non valide.');
    }

    session_regenerate_id(true);
    $_SESSION['user'] = $user;
    CsrfToken::invalidate();
    flash('Accesso effettuato.');
    go();
});

$router->post('logout', static function (): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $parameters = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $parameters['path'],
            'domain' => $parameters['domain'],
            'secure' => $parameters['secure'],
            'httponly' => $parameters['httponly'],
            'samesite' => $parameters['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
    header('Location: ?page=login');
    exit;
});

$router->post('account_create', static function () use ($db): void {
    $actor = require_role($db, ['admin']);
    (new AccountController($db))->create($actor, $_POST);
    flash('Account creato.');
    go('accounts');
});

$router->post('teacher_assignment', static function () use ($db): void {
    $actor = require_role($db, ['admin']);
    (new AccountController($db))->assignTeacher(
        $actor,
        (int) ($_POST['teacher_id'] ?? 0),
        (string) ($_POST['class_name'] ?? '')
    );
    flash('Classe assegnata al docente.');
    go('accounts');
});

$router->post('account_status', static function () use ($db): void {
    $actor = require_role($db, ['admin']);
    $active = (string) ($_POST['active'] ?? '0') === '1';
    (new AccountController($db))->setActive($actor, (int) ($_POST['user_id'] ?? 0), $active);
    flash($active ? 'Account riattivato.' : 'Account disattivato e token revocati.');
    go('accounts');
});

$router->post('api_token_revoke', static function () use ($db): void {
    $actor = require_role($db, ['admin']);
    (new AccountController($db))->revokeApiToken($actor, (int) ($_POST['token_id'] ?? 0));
    flash('Token API revocato.');
    go('accounts');
});

$router->post('change_password', static function () use ($db): void {
    $actor = require_user($db);
    (new AccountController($db))->changePassword(
        $actor,
        (string) ($_POST['current_password'] ?? ''),
        (string) ($_POST['new_password'] ?? '')
    );
    session_regenerate_id(true);
    flash('Password aggiornata.');
    go('profile');
});

$router->post('grade', static function () use ($db): void {
    $actor = require_role($db, ['teacher', 'admin']);
    (new GradeController($db))->create($actor, $_POST);
    flash('Voto registrato.');
    go('manage');
});

$router->post('attendance', static function () use ($db): void {
    $actor = require_role($db, ['teacher', 'admin']);
    (new SchoolController($db))->createAttendance($actor, $_POST);
    flash('Presenza aggiornata.');
    go('manage');
});

$router->post('assessment', static function () use ($db): void {
    $actor = require_role($db, ['teacher', 'admin']);
    (new SchoolController($db))->createAssessment($actor, $_POST);
    flash('Verifica pubblicata.');
    go('manage');
});

$router->post('message', static function () use ($db): void {
    $actor = require_user($db);
    (new SchoolController($db))->sendMessage($actor, $_POST);
    flash('Messaggio inviato.');
    go('messages');
});

$router->post('notification_read', static function () use ($db): void {
    $actor = require_user($db);
    $controller = new NotificationController(new NotificationRepository($db));
    $controller->markRead((int) ($_POST['id'] ?? 0), (int) $actor['id']);
    go('notifications');
});

$router->post('read', static function () use ($db): void {
    $actor = require_user($db);
    (new SchoolController($db))->markMessageRead((int) ($_POST['id'] ?? 0), (int) $actor['id']);
    go('messages');
});

$router->get('login', static function () use ($render, &$error): void {
    $render('login', 'Accedi', ['error' => $error]);
});

$router->get('home', static function () use ($db, $render): void {
    $user = require_user($db);
    $dashboard = (new SchoolController($db))->dashboard($user);
    $render('home', 'Dashboard', ['u' => $user, 'dashboard' => $dashboard]);
});

$router->get('grades', static function () use ($db, $render): void {
    $user = require_role($db, ['student']);
    $rows = (new SchoolController($db))->grades((int) $user['id']);
    $render('grades', 'Voti', ['rows' => $rows]);
});

$router->get('attendance', static function () use ($db, $render): void {
    $user = require_role($db, ['student']);
    $rows = (new SchoolController($db))->attendance((int) $user['id']);
    $render('attendance', 'Presenze', ['rows' => $rows]);
});

$router->get('assessments', static function () use ($db, $render): void {
    $user = require_role($db, ['student']);
    $rows = (new SchoolController($db))->assessments((string) ($user['class_name'] ?? ''));
    $render('assessments', 'Verifiche', ['rows' => $rows]);
});

$router->get('notifications', static function () use ($db, $render): void {
    $user = require_user($db);
    $controller = new NotificationController(new NotificationRepository($db));
    $notifications = $controller->index((int) $user['id']);
    $render('notifications', 'Notifiche', ['notifications' => $notifications]);
});

$router->get('messages', static function () use ($db, $render): void {
    $user = require_user($db);
    $data = (new SchoolController($db))->inbox($user);
    $render('messages', 'Messaggi', ['rows' => $data['messages'], 'recipients' => $data['recipients']]);
});

$router->get('manage', static function () use ($db, $render, &$error): void {
    $user = require_role($db, ['teacher', 'admin']);
    $data = (new SchoolController($db))->managementData($user);
    $render('manage', 'Gestione', [
        'u' => $user,
        'error' => $error,
        'students' => $data['students'],
        'subjects' => $data['subjects'],
        'gradeRows' => $data['grades'],
        'attendanceRows' => $data['attendance'],
        'assessmentRows' => $data['assessments'],
    ]);
});

$router->get('audit', static function () use ($db, $render): void {
    require_role($db, ['admin']);
    $rows = (new AuditController(new AuditLogRepository($db)))->index();
    $render('audit', 'Audit log', ['auditRows' => $rows]);
});

$router->get('accounts', static function () use ($db, $render): void {
    $user = require_role($db, ['admin']);
    $controller = new AccountController($db);
    $accounts = $controller->index();
    $teachers = array_values(array_filter(
        $accounts,
        static fn (array $account): bool => $account['role'] === 'teacher'
    ));

    $render('accounts', 'Account', [
        'u' => $user,
        'accountRows' => $accounts,
        'teachers' => $teachers,
        'tokenRows' => $controller->tokens(),
    ]);
});

$router->get('profile', static function () use ($db, $render): void {
    $user = require_user($db);
    $render('profile', 'Profilo', ['u' => $user]);
});

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    check_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if (!$router->dispatch('POST', $action)) {
            throw new DomainException('Operazione non riconosciuta.');
        }
    } catch (Throwable $exception) {
        // PDOException extends RuntimeException: never show database errors to users.
        $showToUser = ($exception instanceof RuntimeException || $exception instanceof DomainException)
            && !$exception instanceof PDOException;
        if (!$showToUser) {
            error_log(sprintf('[school-digital-hub] %s: %s', $exception::class, $exception->getMessage()));
        }
        $error = $showToUser
            ? $exception->getMessage()
            : 'Operazione non riuscita. Controlla i dati inseriti.';
        $_GET['page'] = match ($action) {
            'login', 'logout' => 'login',
            'account_create', 'teacher_assignment', 'account_status', 'api_token_revoke' => 'accounts',
            'change_password' => 'profile',
            'grade', 'attendance', 'assessment' => 'manage',
            'message', 'read' => 'messages',
            'notification_read' => 'notifications',
            default => 'home',
        };
    }
}

$page = (string) ($_GET['page'] ?? 'home');
if (!$router->dispatch('GET', $page)) {
    http_response_code(404);
    $render('not_found', 'Non trovato');
}
