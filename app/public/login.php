<?php
require __DIR__ . '/../src/db.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = v_login($_POST['login'] ?? null);
    $pass = $_POST['password'] ?? null;
    $user = null;
    $validPass = is_string($pass) && $pass !== '' && strlen($pass) <= 72 && !str_contains($pass, "\0");
    if ($login !== null && $validPass) {
        $st = $pdo->prepare('SELECT id, login, password_hash FROM users WHERE login = ?');
        $st->execute([$login]);
        $user = $st->fetch() ?: null;
    }

    // Для невідомого логіна використовується фіктивний bcrypt-хеш.
    $hash = $user['password_hash'] ?? '$2y$10$1uOd/cQbn/MBfdtEa.HuuOQpV2agtkllGNvPNTzdGaQdzPrbWuf7q';
    $verified = password_verify($validPass ? $pass : '', $hash);
    if ($user !== null && $validPass && $verified) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$user['id'];
        $_SESSION['login'] = $user['login'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $msg = 'Вітаю, ' . $user['login'] . '!';
    } else {
        $msg = 'Невірний логін або пароль';
    }
}

page_start('Вхід');
if ($msg !== '') echo '<p>' . h($msg) . '</p>';
?>
<form method="post"><?= csrf_field() ?>
    Логін: <input name="login" maxlength="30" required>
    Пароль: <input name="password" type="password" maxlength="72" required>
    <button>Увійти</button>
</form>
<?php page_end();
