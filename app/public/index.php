<?php require __DIR__ . '/../src/db.php'; page_start('Навчальний вразливий застосунок');
echo isset($_SESSION['login']) ? 'Ви увійшли як ' . $_SESSION['login'] : 'Ви не авторизовані';
echo '<p>Лабораторна робота № 6. Знайдіть і виправте вразливості.</p>';
page_end();
