<?php

// Базовый класс для работы с файлами
class FileUploader
{
    protected $uploadDir;// папка куда сохраняем файлы
    protected $allowedTypes = [];// список допустимых расширений
    protected $maxSize = 5242880; // 5 МБ по умолчанию
    protected $dataFile = 'files_data.json';// файл с метаданным

    public function __construct($uploadDir = 'uploads/')
    {
        $this->uploadDir = $uploadDir;

        // Если папки ещё нет - создаю её
        if (!file_exists($this->uploadDir)) {
            mkdir($this->uploadDir, 0777, true);
        }
    }

    // Основной метод загрузки файла
    public function uploadFile($file, $comment = '')
    {
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Ошибка загрузки файла');
        }

        // Беру расширение и проверяю, что оно допустимо
        $fileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileType, $this->allowedTypes)) {
            throw new Exception('Недопустимый тип файла');
        }

        // Проверяю размер
        if ($file['size'] > $this->maxSize) {
            throw new Exception('Файл слишком большой');
        }

        // Делаю уникальное имя
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
        $fileName = uniqid() . '_' . $safeName;
        $filePath = $this->uploadDir . $fileName;

        // Двигаю файл из временной папки в нашу
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new Exception('Не удалось сохранить файл');
        }

        // Сохраняю инфу о файле в json
        $this->saveFileData($fileName, $file['name'], $comment, $fileType);

        return $fileName;
    }

    // Удаление файла с диска и записи из JSON
    public function deleteFile($fileName)
    {
        // Строю полный путь из папки + имя файла
        $filePath = $this->uploadDir . $fileName;

        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $this->removeFileData($fileName);

        return true;
    }

    // Сохраняю данные о файле в JSON
    protected function saveFileData($fileName, $originalName, $comment, $fileType)
    {
        $data = $this->loadFileData();

        $fileData = [
            'file_name'     => $fileName,
            'original_name' => $originalName,
            'comment'       => $comment,
            'type'          => $fileType,
            'upload_date'   => date('Y-m-d H:i:s'),
            'class_type'    => get_class($this)
        ];

        $data[] = $fileData;

        file_put_contents(
            $this->dataFile,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    // Удаление записи о файле из JSON
    protected function removeFileData($fileName)
    {
        $data = $this->loadFileData();

        $data = array_filter($data, function ($item) use ($fileName) {
            return $item['file_name'] !== $fileName;
        });

        file_put_contents(
            $this->dataFile,
            json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    // Читаю массив файлов из JSON
    public function loadFileData()
    {
        if (file_exists($this->dataFile)) {
            $json = file_get_contents($this->dataFile);
            return json_decode($json, true) ?: [];
        }

        return [];
    }

    // Возвращаю все файлы для вывода
    public function getAllFiles()
    {
        return $this->loadFileData();
    }

    // Общая сборка карточки Bootstrap
    public function generateCard($fileData)
    {
        $filePath = $this->uploadDir . $fileData['file_name'];
        $currentPage = basename($_SERVER['PHP_SELF']);

        // Передаю только имя файла (без пути), deleteFile сам добавит uploadDir
        $deleteUrl = $currentPage . '?delete=' . urlencode($fileData['file_name']);

        $card  = '<div class="col-md-4 mb-4">';
        $card .= '<div class="card h-100">';
        $card .= $this->generateCardBody($fileData, $filePath);// Bootstrap - 3 колонки в ряд
        $card .= '<div class="card-footer d-flex justify-content-between align-items-center">';
        $card .= '<small class="text-muted">Загружено: ' . $fileData['upload_date'] . '</small>';
        $card .= '<a href="' . $deleteUrl . '" class="btn btn-danger btn-sm" ';
        $card .= 'onclick="return confirm(\'Удалить файл?\')">Удалить</a>';
        $card .= '</div>';
        $card .= '</div>';
        $card .= '</div>';

        return $card;
    }

    // Базовое тело карточки - название, комментарий, кнопка скачать
    protected function generateCardBody($fileData, $filePath)
    {
        return '<div class="card-body">
                    <h5 class="card-title">' . htmlspecialchars($fileData['original_name']) . '</h5>
                    <p class="card-text">' . htmlspecialchars($fileData['comment']) . '</p>
                    <a href="' . $filePath . '" class="btn btn-primary" download>Скачать</a>
                </div>';
    }
}

// Подкласс для загрузки фото
class PhotoUploader extends FileUploader
{
    public function __construct($uploadDir = 'uploads/photos/')
    {
        parent::__construct($uploadDir);

        // Разрешаю только типичные форматы картинок
        $this->allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $this->maxSize = 10 * 1024 * 1024; // 10 МБ
    }

    // Переопределяю тело карточки - показываю превью картинки
    protected function generateCardBody($fileData, $filePath)
    {
        return '<div class="card-body text-center">
                    <img src="' . $filePath . '" class="card-img-top mb-3"
                         alt="' . htmlspecialchars($fileData['original_name']) . '"
                         style="max-height: 200px; object-fit: cover;">
                    <h5 class="card-title">' . htmlspecialchars($fileData['original_name']) . '</h5>
                    <p class="card-text">' . htmlspecialchars($fileData['comment']) . '</p>
                    <a href="' . $filePath . '" class="btn btn-primary" download>Скачать</a>
                </div>';
    }
}

// Подкласс для загрузки документов
class DocumentUploader extends FileUploader
{
    public function __construct($uploadDir = 'uploads/documents/')
    {
        parent::__construct($uploadDir);

        // Разрешаю типичные форматы документов
        $this->allowedTypes = ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx', 'ppt', 'pptx'];
        $this->maxSize = 20 * 1024 * 1024; // 20 МБ
    }

    // Для документов карточка без превью - только название, тип и комментарий
    protected function generateCardBody($fileData, $filePath)
    {
        return '<div class="card-body text-center">
                    <h5 class="card-title">' . htmlspecialchars($fileData['original_name']) . '</h5>
                    <p class="card-text">' . htmlspecialchars($fileData['comment']) . '</p>
                    <p class="text-muted">.' . $fileData['type'] . '</p>
                    <a href="' . $filePath . '" class="btn btn-primary" download>Скачать</a>
                </div>';
    }
}
