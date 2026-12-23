<?php require __DIR__ . '/../src/db.php'; page_start('Вхід');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = $_POST['login'];
    $pass  = md5($_POST['password']);                                    // слабкий хеш без солі
    $sql   = "SELECT * FROM users WHERE login = '$login' AND password_md5 = '$pass'";   // SQL-ін'єкція
    $row   = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $_SESSION['uid'] = $row['id']; $_SESSION['login'] = $row['login'];  // ID сесії не оновлюється
        echo "Вітаю, {$row['login']}!";
    } else {
        echo 'Невірний логін або пароль';
    }
}
?>
<form method="post">
  Логін: <input name="login"> Пароль: <input name="password" type="password">
  <button>Увійти</button>
</form>
<?php page_end();
