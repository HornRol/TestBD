<?php require __DIR__ . '/../src/db.php'; page_start('Гостьова книга');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {                             // без CSRF-токена і без валідації
    $st = $pdo->prepare('INSERT INTO messages (author, body) VALUES (?, ?)');
    $st->execute([$_POST['author'], $_POST['body']]);
}
?>
<form method="post">
  Ім'я: <input name="author"><br><textarea name="body" rows="3" cols="40"></textarea><br><button>Надіслати</button>
</form><hr>
<?php
foreach ($pdo->query('SELECT author, body, created_at FROM messages ORDER BY id DESC') as $m) {
    echo "<p><b>{$m['author']}</b> ({$m['created_at']}):<br>{$m['body']}</p>";   // збережений XSS
}
page_end();
