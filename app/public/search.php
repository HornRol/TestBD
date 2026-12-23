<?php require __DIR__ . '/../src/db.php'; page_start('Пошук студентів');
$q = $_GET['q'] ?? '';
?>
<form method="get"><input name="q" value=""> <button>Шукати</button></form>
<?php
if ($q !== '') {
    echo "<p>Результати для: $q</p>";                                    // відображений XSS
    $sql  = "SELECT id, full_name, group_name, email FROM students WHERE full_name LIKE '%$q%'";   // SQL-ін'єкція
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    echo '<table border="1"><tr><th>ID</th><th>ПІБ</th><th>Група</th><th>Email</th></tr>';
    foreach ($rows as $r) echo "<tr><td>{$r['id']}</td><td>{$r['full_name']}</td><td>{$r['group_name']}</td><td>{$r['email']}</td></tr>";
    echo '</table>';
}
page_end();
