<?php
session_start();
require_once("header.php");
include 'db.php';


// Проверка авторизации
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['user_id'])) {
    header("Location: login.php");
    exit;
}



function clearUserComplaintsCache($userId) {
    if (!is_dir('cache')) return;
    $files = glob("cache/complaints_user_{$userId}_*.json");
    if ($files) {
        foreach ($files as $file) {
            unlink($file);
        }
    }
    $apiFiles = glob("cache/api_complaints_user_{$userId}_*.json");
    if ($apiFiles) {
        foreach ($apiFiles as $file) {
            unlink($file);
        }
    }
}

function getUserComplaintsCache($userId, $page, $limit) {
    $cacheKey = "complaints_user_{$userId}_page_{$page}_limit_{$limit}";
    $cacheFile = "cache/{$cacheKey}.json";
    $cacheTime = 300;
    
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTime)) {
        return json_decode(file_get_contents($cacheFile), true);
    }
    return null;
}

function saveUserComplaintsCache($userId, $page, $limit, $data) {
    if (!is_dir('cache')) {
        mkdir('cache', 0777, true);
    }
    $cacheKey = "complaints_user_{$userId}_page_{$page}_limit_{$limit}";
    $cacheFile = "cache/{$cacheKey}.json";
    file_put_contents($cacheFile, json_encode($data, JSON_UNESCAPED_UNICODE));
}



function uploadComplaintPhoto($tempPath, $originalName, $complaintId, $index) {
    if (!file_exists($tempPath)) return false;
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $fileType = mime_content_type($tempPath);
    if (!in_array($fileType, $allowedTypes)) return false;
    
    if (filesize($tempPath) > 5 * 1024 * 1024) return false;
    
    $dateFolder = date('Y/m/d');
    $uploadDir = "uploads/complaints/{$dateFolder}/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $filename = "complaint_{$complaintId}_{$index}_" . time() . ".{$ext}";
    $filepath = $uploadDir . $filename;
    
    if (move_uploaded_file($tempPath, $filepath)) {
        return $filepath;
    }
    return false;
}



$errors = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['complaint_topic'] = htmlspecialchars(trim($_POST['complaint_topic'] ?? ''), ENT_QUOTES, 'UTF-8');
    $formData['complaint_type'] = htmlspecialchars(trim($_POST['complaint_type'] ?? ''), ENT_QUOTES, 'UTF-8');
    $formData['violation_location'] = htmlspecialchars(trim($_POST['violation_location'] ?? ''), ENT_QUOTES, 'UTF-8');
    $formData['violation_date'] = htmlspecialchars(trim($_POST['violation_date'] ?? ''), ENT_QUOTES, 'UTF-8');
    $formData['violation_time'] = htmlspecialchars(trim($_POST['violation_time'] ?? ''), ENT_QUOTES, 'UTF-8');
    $formData['car_number'] = preg_replace('/[^A-ZА-Я0-9]/ui', '', strtoupper($_POST['car_number'] ?? ''));
    $formData['violation_description'] = htmlspecialchars(trim($_POST['violation_description'] ?? ''), ENT_QUOTES, 'UTF-8');
    
    if (empty($formData['complaint_topic'])) $errors[] = "Укажите тему жалобы";
    if (empty($formData['complaint_type']) || $formData['complaint_type'] === 'Выберите тип') $errors[] = "Выберите тип нарушения";
    if (empty($formData['car_number'])) $errors[] = "Укажите номер автомобиля";
    if (strlen($formData['car_number']) < 5) $errors[] = "Номер автомобиля слишком короткий";
    
    $hasFiles = isset($_FILES['file']) && $_FILES['file']['error'][0] !== UPLOAD_ERR_NO_FILE;
    if (!$hasFiles) $errors[] = "Загрузите фото-доказательства";
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                INSERT INTO complaints (
                    complaint_topic, complaint_type, violation_location, 
                    violation_date, violation_time, car_number, 
                    violation_description, user_id, status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'в обработке', NOW())
            ");
            
            $stmt->execute([
                $formData['complaint_topic'],
                $formData['complaint_type'],
                $formData['violation_location'],
                $formData['violation_date'],
                $formData['violation_time'],
                $formData['car_number'],
                $formData['violation_description'],
                $_SESSION['user']['user_id']
            ]);
            
            $complaintId = $pdo->lastInsertId();
            $photoPaths = [];
            
            if ($hasFiles) {
                $files = $_FILES['file'];
                $fileCount = min(count($files['name']), 5);
                
                for ($i = 0; $i < $fileCount; $i++) {
                    if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                    
                    $filepath = uploadComplaintPhoto(
                        $files['tmp_name'][$i],
                        $files['name'][$i],
                        $complaintId,
                        $i
                    );
                    
                    if ($filepath) {
                        $photoPaths[] = $filepath;
                    }
                }
                
                if (!empty($photoPaths)) {
                    $updateStmt = $pdo->prepare("
                        UPDATE complaints 
                        SET photo = ? 
                        WHERE complaint_id = ?
                    ");
                    $updateStmt->execute([
                        json_encode($photoPaths, JSON_UNESCAPED_UNICODE),
                        $complaintId
                    ]);
                }
            }
            
            $pdo->commit();
            
            // Очищаем кэш пользователя
            clearUserComplaintsCache($_SESSION['user']['user_id']);
            
            $_SESSION['success'] = "Жалоба №{$complaintId} успешно отправлена!";
            header("Location: form.php?success=1");
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Ошибка при сохранении: " . $e->getMessage();
            error_log("Complaint error: " . $e->getMessage());
        }
    }
}
?>




 <div class="form_container">
    <div class="form_block">
        <h2 class="form_title">Жалоба</h2>
        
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

        <form action="form.php" method="post" enctype="multipart/form-data">
            <label for="subject" class="form_label">Тема Жалобы</label>
            <input 
                type="text"
                id="subject"
                class="form_input subject"
                name="complaint_topic"
                value="<?= $formData['complaint_topic'] ?? '' ?>"
                placeholder="Неправильная парковка"
                required
            >

            <label for="violation_type" class="form_label second_label validation_flex">Тип нарушения</label>
            <select id="violation_type" name="complaint_type" class="form_select" required>
                <option value="">Выберите тип</option>
                <option value="Неправильная парковка" <?= isset($formData['complaint_type']) && $formData['complaint_type'] === 'Неправильная парковка' ? 'selected' : '' ?>>Неправильная парковка</option>
                <option value="Неправильный обгон" <?= isset($formData['complaint_type']) && $formData['complaint_type'] === 'Неправильный обгон' ? 'selected' : '' ?>>Неправильный обгон</option>
                <option value="Превышение скорости" <?= isset($formData['complaint_type']) && $formData['complaint_type'] === 'Превышение скорости' ? 'selected' : '' ?>>Превышение скорости</option>
                <option value="ДТП" <?= isset($formData['complaint_type']) && $formData['complaint_type'] === 'ДТП' ? 'selected' : '' ?>>ДТП</option>
                <option value="Другое" <?= isset($formData['complaint_type']) && $formData['complaint_type'] === 'Другое' ? 'selected' : '' ?>>Другое</option>
            </select>

            <label for="location" class="form_label second_label">Место нарушения</label>
            <input 
                type="text" 
                id="location" 
                class="form_input" 
                name="violation_location" 
                value="<?= $formData['violation_location'] ?? '' ?>" 
                placeholder="Ул. Пушкина, 19" 
                required
            >

            <label for="date" class="form_label second_label">Дата нарушения</label>
            <input 
                type="date" 
                id="date" 
                class="form_input" 
                name="violation_date" 
                value="<?= $formData['violation_date'] ?? '' ?>" 
                required
            >

            <label for="time" class="form_label second_label">Время нарушения</label>
            <input 
                type="time" 
                id="time" 
                class="form_input" 
                name="violation_time" 
                value="<?= $formData['violation_time'] ?? '' ?>" 
                required
            >

            <label for="car_number" class="form_label second_label">Номер машины</label>
            <input 
                type="text" 
                id="car_number" 
                class="form_input" 
                name="car_number" 
                value="<?= $formData['car_number'] ?? '' ?>" 
                required
            >

            <label for="description" class="form_label second_label">Описание нарушения</label>
            <textarea 
                id="description" 
                name="violation_description" 
                rows="3" 
                class="form_textarea" 
                placeholder="Припарковался на месте для инвалидов" 
                required
            ><?= $formData['violation_description'] ?? '' ?></textarea>

            <label for="file" class="form_label second_label">Прикрепите фото-доказательства</label>
            <input 
                type="file" 
                id="file" 
                name="file[]" 
                class="form_photo" 
                multiple 
                required
            >
            <small>На фото должен быть чётко виден номер автомобиля. Максимум 5 файлов по 5MB каждый (JPEG, PNG, GIF).</small>

            <input type="hidden" name="status" value="в обработке">

            <div class="form_button_flex">
                <button type="submit" class="form_button">Отправить жалобу</button>
            </div>
        </form>
    </div>
    <div class="park_block">
        <a href="parking.php" class="park_a">Неправильная парковка?</a>
    </div>
 </div>
<?php
require_once("footer.php");
?>