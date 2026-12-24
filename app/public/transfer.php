<?php
require __DIR__ . '/../src/db.php';
require_login();
$from = (int)$_SESSION['uid'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $to = v_int($_POST['to'] ?? null);
    $amount = v_amount($_POST['amount'] ?? null);

    if ($to === null || $amount === null || $from === $to) {
        $msg = 'Некоректні дані: отримувач — інший користувач, сума — додатна, до 2 знаків.';
    } else {
        $pdo->beginTransaction();
        try {
            // Однаковий порядок блокування рядків.
            $st = $pdo->prepare('SELECT id, balance FROM users WHERE id IN (?, ?) ORDER BY id FOR UPDATE');
            $st->execute([min($from, $to), max($from, $to)]);
            $balances = array_column($st->fetchAll(), 'balance', 'id');

            if (!isset($balances[$from], $balances[$to])) {
                $pdo->rollBack();
                $msg = 'Користувача не знайдено';
            } elseif ((float)$balances[$from] < (float)$amount) {
                $pdo->rollBack();
                $msg = 'Недостатньо коштів';
            } else {
                $debit = $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?');
                $debit->execute([$amount, $from]);

                $credit = $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
                $credit->execute([$amount, $to]);

                $pdo->commit();
                $msg = 'Переказано ' . $amount . ' користувачу #' . $to;
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}

$st = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
$st->execute([$from]);
$bal = $st->fetchColumn();
page_start('Переказ коштів');
if ($msg !== '') echo '<p>' . h($msg) . '</p>';
echo '<p>Ваш баланс: ' . h((string)$bal) . '</p>';
?>
<form method="post"><?= csrf_field() ?>
    Кому (ID): <input name="to" required>
    Сума: <input name="amount" required>
    <button>Надіслати</button>
</form>
<?php page_end();
