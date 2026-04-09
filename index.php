<?php
require_once 'FileUploader.php';

$message = '';

// Обработка отправки формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type    = $_POST['type'] ?? 'photo';
    $comment = $_POST['comment'] ?? '';
    $file    = $_FILES['file'] ?? null;

    try {
        // В зависимости от выбранного типа создаю нужный объект
        if ($type === 'photo') {
            $uploader = new PhotoUploader();
        } else {
            $uploader = new DocumentUploader();
        }

        $uploader->uploadFile($file, $comment);
        $message = 'Файл успешно загружен';
    } catch (Exception $e) {
        $message = 'Ошибка: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Загрузка файлов</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
    <h2>Загрузка файла</h2>

    <?php if ($message): ?>
        <div class="alert alert-info mt-3"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="mt-3">
        <div class="mb-3">
            <label class="form-label">Тип файла</label>
            <select name="type" class="form-select">
                <option value="photo">Фото</option>
                <option value="document">Документ</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Файл</label>
            <input type="file" name="file" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Комментарий</label>
            <input type="text" name="comment" class="form-control">
        </div>

        <button type="submit" class="btn btn-primary">Загрузить</button>
    </form>

    <div class="mt-4">
        <a href="photos.php" class="btn btn-outline-secondary me-2">Смотреть фото</a>
        <a href="documents.php" class="btn btn-outline-secondary">Смотреть документы</a>
    </div>
</div>
</body>
</html>
