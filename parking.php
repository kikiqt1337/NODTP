<?php
session_start();
require_once("header.php");
include 'db.php';

// Проверка авторизации
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['user_id'])) {
    header("Location: login.php");
    exit;
}


function uploadPhoto($tempPath, $originalName, $complaintId, $index) {
    if (!file_exists($tempPath)) {
        return false;
    }
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $fileType = mime_content_type($tempPath);
    if (!in_array($fileType, $allowedTypes)) {
        return false;
    }
    if (filesize($tempPath) > 5 * 1024 * 1024) {
        return false;
    }
    $uploadDir = 'uploads/parking/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $filename = 'parking_' . $complaintId . '_' . $index . '_' . time() . '.' . $ext;
    $filepath = $uploadDir . $filename;
    if (move_uploaded_file($tempPath, $filepath)) {
        return $filepath;
    }
    return false;
}


$errors = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'violation_location' => trim($_POST['violation_location'] ?? ''),
        'car_number' => trim($_POST['car_number'] ?? ''),
        'description' => trim($_POST['description'] ?? '')
    ];

    if (empty($formData['violation_location'])) {
        $errors[] = "Укажите место нарушения";
    }
    if (empty($formData['car_number'])) {
        $errors[] = "Укажите номер автомобиля";
    } else {

        $formData['car_number'] = preg_replace('/[^A-ZА-Я0-9]/ui', '', strtoupper($formData['car_number']));
        if (strlen($formData['car_number']) < 5) {
            $errors[] = "Номер автомобиля слишком короткий";
        }
    }

    $hasFiles = isset($_FILES['file']) && $_FILES['file']['error'][0] !== UPLOAD_ERR_NO_FILE;
    if (!$hasFiles) {
        $errors[] = "Загрузите фото-доказательства";
    }
    

    if (empty($errors)) {
        try {

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO parking_complaints 
                (user_id, violation_location, car_number, description, status, created_at) 
                VALUES (?, ?, ?, ?, 'в обработке', NOW())
            ");
            
            $stmt->execute([
                $_SESSION['user']['user_id'],
                $formData['violation_location'],
                $formData['car_number'],
                $formData['description']
            ]);
            
            $complaintId = $pdo->lastInsertId();
            $photoPaths = [];
            
            // Загружаем файлы
            if ($hasFiles) {
                $files = $_FILES['file'];
                $fileCount = min(count($files['name']), 3); 
                
                for ($i = 0; $i < $fileCount; $i++) {
                    if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                        continue;
                    }
                    
                    $filepath = uploadPhoto(
                        $files['tmp_name'][$i],
                        $files['name'][$i],
                        $complaintId,
                        $i
                    );
                    
                    if ($filepath) {
                        $photoPaths[] = $filepath;
                    }
                }
                
                // Обновляем запись с путями к файлам
                if (!empty($photoPaths)) {
                    $updateStmt = $pdo->prepare("
                        UPDATE parking_complaints 
                        SET photo = ? 
                        WHERE parking_id = ?
                    ");
                    $updateStmt->execute([
                        json_encode($photoPaths),
                        $complaintId
                    ]);
                }
            }

            $pdo->commit();

            $_SESSION['success'] = "Жалоба №{$complaintId} успешно отправлена!";
            header("Location: parking.php?success=1");
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Ошибка при сохранении: " . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Жалоба на парковку</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="form_container">
    <div class="form_block">
        <h2 class="form_title">Жалоба на парковку</h2>
        
        <div class="parking-highlight">
            <p><strong>Важно:</strong> Заполняйте эту форму только для нарушений правил парковки</p>
        </div>
        
        <?php if (!empty($_SESSION['success'])): ?>
            <div class="success-message"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="error-messages">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="parking.php" method="post" enctype="multipart/form-data" id="parkingForm">
            <label for="location" class="form_label second_label">Место парковки (адрес)</label>
            <input 
                type="text" 
                id="location" 
                class="form_input" 
                name="violation_location" 
                value="<?= htmlspecialchars($formData['violation_location'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                placeholder="Например: ул. Пушкина, 19, у входа в магазин" 
                required
            >

            <label for="car_number" class="form_label second_label">Номер автомобиля</label>
            <input 
                type="text" 
                id="car_number" 
                class="form_input" 
                name="car_number" 
                value="<?= htmlspecialchars($formData['car_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                placeholder="А123БВ777" 
                required
                pattern="[А-ЯA-Z]{1}\d{3}[А-ЯA-Z]{2}\d{2,3}"
                title="Формат: одна буква, три цифры, две буквы, две-три цифры"
            >
            

            <label for="description" class="form_label second_label">Описание нарушения</label>
            <textarea 
                id="description" 
                name="description" 
                rows="4" 
                class="form_textarea" 
                placeholder="Опишите подробно нарушение. Например: 'Автомобиль припаркован на газоне, полностью перекрыл пешеходную дорожку'" 
                required
            ><?= htmlspecialchars($formData['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

            <label for="file" class="form_label second_label">Фото-доказательства</label>
            <input 
                type="file" 
                id="file" 
                name="file[]" 
                class="form_photo" 
                multiple 
                required
                accept="image/jpeg,image/png,image/gif"
            >
            <small>Максимум 3 файла по 5MB каждый (JPEG, PNG, GIF)</small>

            <div class="form_button_flex">
                <button type="submit" class="form_button">
                    Отправить жалобу 
                </button>
            </div>

        </form>
        
        
    </div>
</div>

<script>

document.getElementById('file').addEventListener('change', function(e) {
    const files = e.target.files;
    const maxFiles = 3;
    const maxSize = 5 * 1024 * 1024; // 5MB
    
    if (files.length > maxFiles) {
        alert('Можно загрузить не более ' + maxFiles + ' файлов');
        this.value = '';
        return;
    }
    
    for (let i = 0; i < files.length; i++) {
        if (files[i].size > maxSize) {
            alert('Файл "' + files[i].name + '" слишком большой. Максимальный размер: 5MB');
            this.value = '';
            return;
        }
    }
});

// Подсказка для номера автомобиля
document.getElementById('car_number').addEventListener('input', function(e) {
    // Автоматическое приведение к верхнему регистру
    this.value = this.value.toUpperCase();
    
    // Удаление пробелов
    this.value = this.value.replace(/\s/g, '');
});
</script>

<?php require_once("footer.php"); ?>
</body>
</html>