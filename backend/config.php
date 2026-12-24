<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('Asia/Manila');

const DB_HOST = '127.0.0.1';
const DB_PORT = 3307;
const DB_NAME = 'grading_system';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $tableCheck = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='users'");
        if ((int) $tableCheck->fetchColumn() > 0)
            $pdo->exec("CREATE TABLE IF NOT EXISTS student_assignments (id INT AUTO_INCREMENT PRIMARY KEY, student_id INT NOT NULL UNIQUE, teacher_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(teacher_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    return $pdo;
}
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function user(): ?array
{
    return $_SESSION['user'] ?? null;
}
function require_login(): void
{
    if (!user()) {
        header('Location: index.php');
        exit;
    }
}
function require_role(string ...$roles): void
{
    require_login();
    if (!in_array(user()['role'], $roles, true)) {
        http_response_code(403);
        exit('Hindi awtorisado ang access na ito.');
    }
}
function notice(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}
function go(string $page): never
{
    header('Location: index.php?page=' . $page);
    exit;
}
function log_event(int $userId, string $message): void
{
    $q = db()->prepare('INSERT INTO notifications(user_id,message) VALUES(?,?)');
    $q->execute([$userId, $message]);
}
function csrf_token(): string
{
    if (empty($_SESSION['csrf']))
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Session expired. Reload the page and try again.');
    }
}
function icon(string $name): string
{
    $allowed = ['grid', 'classes', 'review', 'report', 'users', 'edit', 'grades', 'bell', 'logout', 'spark', 'sun', 'moon', 'print', 'arrow', 'menu', 'close'];
    $symbol = in_array($name, $allowed, true) ? $name : 'grid';
    return '<svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons.svg#' . $symbol . '"></use></svg>';
}
