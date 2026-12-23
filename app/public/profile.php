<?php require __DIR__ . '/../src/db.php'; page_start('Профіль');
if (!isset($_SESSION['uid'])) { echo 'Спершу увійдіть.'; page_end(); exit; }
$id  = $_GET['id'] ?? $_SESSION['uid'];                                  // перевірки власника немає (IDOR)
$row = $pdo->query("SELECT login, email, secret_note, balance FROM users WHERE id = $id")->fetch(PDO::FETCH_ASSOC);
if ($row) {
    echo "<p>Логін: {$row['login']}<br>Email: {$row['email']}<br>Баланс: {$row['balance']}<br>Нотатка: {$row['secret_note']}</p>";
} else echo 'Не знайдено';
page_end();
