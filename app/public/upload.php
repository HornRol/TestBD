<?php
require __DIR__ . '/../src/db.php';
require_login();
$msg = '';
// src/storage розміщено поза DocumentRoot (/var/www/html).
$dir = __DIR__ . '/../src/storage';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = $_FILES['f'] ?? null;
    $allowed = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'];

    if (!is_array($f) ||
        ($f['error'] ?? null) !== UPLOAD_ERR_OK ||
        !is_int($f['size'] ?? null) || $f['size'] <= 0 || $f['size'] > 1024 * 1024 ||
        !is_string($f['tmp_name'] ?? null) || !is_string($f['name'] ?? null) ||
        !is_uploaded_file($f['tmp_name'])) {
        $msg = 'Файл не завантажено або перевищує 1 МБ.';
    } else {
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset($allowed[$ext]) || $allowed[$ext] !== $mime) {
            $msg = 'Дозволені лише JPG, PNG та PDF (перевіряється вміст файлу).';
        } elseif ((!is_dir($dir) && !mkdir($dir, 0750, true)) || !is_writable($dir)) {
            $msg = 'Не вдалося зберегти файл.';
            error_log('Upload storage is not writable');
        } else {
            $name = bin2hex(random_bytes(16)) . '.' . $ext;
            if (move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
                $msg = 'Файл збережено: ' . $name;
            } else {
                $msg = 'Не вдалося зберегти файл.';
            }
        }
    }
}

page_start('Завантаження файлів');
if ($msg !== '') echo '<p>' . h($msg) . '</p>';
?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
    <input type="file" name="f" accept=".jpg,.png,.pdf" required><button>Завантажити</button>
</form>
<?php page_end();
