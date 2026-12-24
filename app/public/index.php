<?php
require __DIR__ . '/../src/db.php';

page_start('Навчальний застосунок (виправлений)');
echo isset($_SESSION['login'])
    ? 'Ви увійшли як ' . h($_SESSION['login'])
    : 'Ви не авторизовані';
echo '<p>Лабораторна робота № 6. Захист веб-застосунку.</p>';
page_end();
