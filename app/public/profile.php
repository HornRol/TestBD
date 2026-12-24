<?php
require __DIR__ . '/../src/db.php';
require_login();
$uid = (int)$_SESSION['uid'];
$id = isset($_GET['id']) ? v_int($_GET['id']) : $uid;

$st = $pdo->prepare('SELECT role FROM users WHERE id = ?');
$st->execute([$uid]);
$role = $st->fetchColumn();

if ($role === false || $id === null || ($id !== $uid && $role !== 'admin')) {
    http_response_code(403);
    page_start('Профіль');
    echo 'Доступ заборонено';
    page_end();
    exit;
}

$st = $pdo->prepare('SELECT login, email, secret_note, balance FROM users WHERE id = ?');
$st->execute([$id]);
$row = $st->fetch();
if (!$row) http_response_code(404);

page_start('Профіль');
if ($row) {
    echo '<p>Логін: ' . h($row['login']) . '<br>Email: ' . h($row['email'])
        . '<br>Баланс: ' . h((string)$row['balance']) . '<br>Нотатка: ' . h($row['secret_note']) . '</p>';
} else {
    echo 'Не знайдено';
}
page_end();
