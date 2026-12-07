<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_name('campus_lost_found');
    session_set_cookie_params([
        'path' => rtrim(app_config()['base_path'], '/') . '/',
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}
header('Cache-Control: no-store');

function url(string $path = ''): string {
    return rtrim(app_config()['base_path'], '/') . '/' . ltrim($path, '/');
}
function redirect(string $path): void {
    header('Location: ' . url($path), true, 303);
    exit;
}
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function current_user(): ?array {
    static $checked = false;
    static $user = null;
    if (!$checked) {
        $checked = true;
        if (isset($_SESSION['user_id'])) {
            $stmt = db()->prepare('SELECT UserID, FirstName, LastName, Email, Role FROM `User` WHERE UserID = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
        }
    }
    return $user;
}
function require_login(): array {
    $user = current_user();
    if (!$user) redirect('login.php');
    return $user;
}
function require_role(string $role): array {
    $user = require_login();
    if ($user['Role'] !== $role) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
    return $user;
}
function require_staff(): array {
    return require_role('staff');
}
function require_regular(): array {
    return require_role('regular');
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}
function require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Invalid form token. Refresh the page and try again.');
    }
}
function flash(string $message): void {
    $_SESSION['flash'] = $message;
}
function take_flash(): ?string {
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}
function field(array $data, string $name, int $max, bool $required = true): string {
    $value = $data[$name] ?? '';
    if (!is_string($value)) throw new InvalidArgumentException('Invalid input.');
    $value = trim($value);
    if (($required && $value === '') || strlen($value) > $max) {
        throw new InvalidArgumentException('Check ' . str_replace('_', ' ', $name) . ' (maximum ' . $max . ' bytes).');
    }
    return $value;
}
function positive_id($value): int {
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) throw new InvalidArgumentException('Invalid record ID.');
    return $id;
}
function is_constraint_error(PDOException $error): bool {
    return $error->getCode() === '23000';
}

function date_field($value): string {
    if (!is_string($value)) throw new InvalidArgumentException('Enter a valid date.');
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value || $value > date('Y-m-d')) {
        throw new InvalidArgumentException('Enter a valid date that is not in the future.');
    }
    return $value;
}

// Recheck the current account password before changing or deleting the account.
function password_matches(string $stored, $password): bool {
    if (!is_string($password) || strlen($password) > 1024) return false;
    return preg_match('/^[a-f0-9]{64}$/i', $stored)
        ? hash_equals(strtolower($stored), hash('sha256', $password))
        : password_verify($password, $stored);
}
