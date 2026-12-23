<?php require __DIR__ . '/../src/db.php'; page_start('Завантаження файлів');
@mkdir(__DIR__ . '/uploads');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['f'])) {
    $name = $_FILES['f']['name'];                                        // оригінальне ім'я, без перевірки типу й розміру
    move_uploaded_file($_FILES['f']['tmp_name'], __DIR__ . '/uploads/' . $name);   // каталог доступний за URL і виконується
    echo "Файл збережено: <a href='/uploads/$name'>$name</a>";
}
?>
<form method="post" enctype="multipart/form-data"><input type="file" name="f"> <button>Завантажити</button></form>
<?php page_end();
