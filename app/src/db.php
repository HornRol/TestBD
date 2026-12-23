<?php
// ВРАЗЛИВИЙ застосунок для лабораторної № 6 — НЕ використовувати в реальних проєктах!
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        getenv('DB_HOST') ?: 'db', getenv('DB_PORT') ?: '3306', getenv('DB_NAME') ?: 'secdemo'),
    getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
session_start();

function page_start(string $title): void {
    echo "<!doctype html><html lang='uk'><head><meta charset='utf-8'><title>$title</title></head><body>";
    echo "<h1>$title</h1><p><a href='/'>Головна</a> | <a href='/login.php'>Вхід</a> | <a href='/search.php'>Пошук студентів</a> | "
       . "<a href='/guestbook.php'>Гостьова книга</a> | <a href='/profile.php'>Профіль</a> | "
       . "<a href='/transfer.php'>Переказ</a> | <a href='/upload.php'>Файли</a></p><hr>";
}
function page_end(): void { echo '</body></html>'; }
