<?php
declare(strict_types=1);

// Помилки — у журнал, а не на сторінку.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: text/html; charset=UTF-8');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

set_exception_handler(function (Throwable $e): void {
    error_log((string)$e);
    http_response_code(500);
    echo 'Сталася внутрішня помилка. Спробуйте пізніше.';
});

// Параметри cookie встановлюються до відкриття сесії.
ini_set('session.use_strict_mode', '1');
$https = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => $https
]);
session_start();

// Сесії, створені до виправлення застосунку, більше не авторизують.
if (($_SESSION['security_version'] ?? null) !== 1) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['security_version'] = 1;
}

// Обліковий запис визначається поточним Docker Compose.
// Перехід на мінімальні привілеї виконується у кроці 5.
$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    getenv('DB_HOST') ?: 'db',
    getenv('DB_PORT') ?: '3306',
    getenv('DB_NAME') ?: 'secdemo'
);
$pdo = new PDO($dsn, (string)getenv('DB_USER'), (string)getenv('DB_PASS'), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_check(): void {
    $token = $_POST['csrf'] ?? null;
    $expected = $_SESSION['csrf'] ?? null;
    if (!is_string($token) || !is_string($expected) ||
        $token === '' || $expected === '' || !hash_equals($expected, $token)) {
        http_response_code(403);
        exit('Недійсний CSRF-токен');
    }
}

function v_login(mixed $s): ?string {
    return is_string($s) && preg_match('/^[A-Za-z0-9_]{3,30}$/D', $s)
        ? $s : null;
}

function v_query(mixed $s): ?string {
    if (!is_string($s)) return null;
    $s = trim($s);
    return preg_match('/^[\p{L}\p{N} \-]{1,50}$/uD', $s) ? $s : null;
}

function v_text(mixed $s, int $min, int $max): ?string {
    if (!is_string($s)) return null;
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s);
    if ($s === null) return null;
    $s = trim($s);
    // Підрахунок Unicode-символів без необхідності додавати mbstring до образу.
    $length = preg_match_all('/./us', $s);
    return $length !== false && $length >= $min && $length <= $max ? $s : null;
}

function v_int(mixed $v): ?int {
    if (!is_string($v) && !is_int($v)) return null;
    $r = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $r === false ? null : $r;
}

function v_amount(mixed $v): ?string {
    return is_string($v) && preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $v) && (float)$v > 0
        ? $v : null;
}

function page_start(string $title): void {
    echo '<!doctype html><html lang="uk"><head><meta charset="utf-8"><title>' . h($title) . '</title></head><body>';
    echo '<h1>' . h($title) . '</h1><p><a href="/">Головна</a> | <a href="/login.php">Вхід</a> | <a href="/search.php">Пошук студентів</a> | '
       . '<a href="/guestbook.php">Гостьова книга</a> | <a href="/profile.php">Профіль</a> | '
       . '<a href="/transfer.php">Переказ</a> | <a href="/upload.php">Файли</a></p><hr>';
}

function page_end(): void {
    echo '</body></html>';
}

function require_login(): void {
    if (!isset($_SESSION['uid'])) {
        http_response_code(403);
        page_start('Потрібен вхід');
        echo 'Спершу увійдіть.';
        page_end();
        exit;
    }
}
