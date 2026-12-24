<?php
require __DIR__ . '/../src/db.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $author = v_text($_POST['author'] ?? null, 2, 50);
    $body = v_text($_POST['body'] ?? null, 1, 500);

    if ($author === null || $body === null) {
        $err = "Ім'я: 2–50 символів, повідомлення: 1–500 символів.";
    } else {
        $st = $pdo->prepare('INSERT INTO messages (author, body) VALUES (?, ?)');
        $st->execute([$author, $body]);
        header('Location: /guestbook.php', true, 303);
        exit;
    }
}

page_start('Гостьова книга');
if ($err !== '') echo '<p>' . h($err) . '</p>';
?>
<form method="post"><?= csrf_field() ?>
    Ім'я: <input name="author" maxlength="50" required><br>
    <textarea name="body" rows="3" cols="40" maxlength="500" required></textarea><br>
    <button>Надіслати</button>
</form><hr>
<?php
foreach ($pdo->query('SELECT author, body, created_at FROM messages ORDER BY id DESC') as $m) {
    echo '<p><b>' . h($m['author']) . '</b> (' . h($m['created_at']) . '):<br>'
        . nl2br(h($m['body'])) . '</p>';
}
page_end();
