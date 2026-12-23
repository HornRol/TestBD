<?php require __DIR__ . '/../src/db.php'; page_start('Переказ коштів');
if (!isset($_SESSION['uid'])) { echo 'Спершу увійдіть.'; page_end(); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {                             // без CSRF-токена
    $to = $_POST['to']; $amount = $_POST['amount'];                      // без перевірки: від'ємна сума, ліміт, існування отримувача
    $pdo->exec("UPDATE users SET balance = balance - $amount WHERE id = {$_SESSION['uid']}");
    $pdo->exec("UPDATE users SET balance = balance + $amount WHERE id = $to");     // без транзакції
    echo "Переказано $amount користувачу #$to";
}
$bal = $pdo->query("SELECT balance FROM users WHERE id = {$_SESSION['uid']}")->fetchColumn();
echo "<p>Ваш баланс: $bal</p>";
?>
<form method="post">Кому (ID): <input name="to"> Сума: <input name="amount"> <button>Надіслати</button></form>
<?php page_end();
