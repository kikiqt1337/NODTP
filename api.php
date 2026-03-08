<?php
session_start();
header('Content-Type: application/json');
include 'db.php';

// Проверка авторизации
if (!isset($_SESSION['user']['user_id'])) {
    echo json_encode(['error' => 'Не авторизован']);
    exit;
}

// Получаем параметры
$action = $_GET['action'] ?? '';
$userId = $_SESSION['user']['user_id'];

// Функция сжатия ответа
function compressOutput($data) {
    if (function_exists('gzencode') && strpos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false) {
        header('Content-Encoding: gzip');
        return gzencode(json_encode($data, JSON_UNESCAPED_UNICODE), 6);
    }
    return json_encode($data, JSON_UNESCAPED_UNICODE);
}

switch ($action) {
    case 'get_complaints':
        // Пагинация
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $limit = isset($_GET['limit']) ? min(20, max(5, intval($_GET['limit']))) : 10;
        $offset = ($page - 1) * $limit;
        
        // Кэширование
        $cacheKey = "api_complaints_user_{$userId}_page_{$page}";
        $cacheFile = "cache/{$cacheKey}.json";
        $cacheTime = 120; 
        
        if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTime)) {
            $response = json_decode(file_get_contents($cacheFile), true);
            $response['cache'] = true;
            echo compressOutput($response);
            exit;
        }
        
        try {
           
            $stmt = $pdo->prepare("
                SELECT 
                    complaint_id,
                    complaint_topic,
                    car_number,
                    status,
                    DATE_FORMAT(created_at, '%d.%m.%Y') as date,
                    CASE 
                        WHEN photo IS NULL OR photo = '[]' THEN 0
                        ELSE JSON_LENGTH(photo)
                    END as photos_count
                FROM complaints 
                WHERE user_id = ? 
                AND deleted_at IS NULL
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?
            ");
            
            $stmt->execute([$userId, $limit, $offset]);
            $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Получаем общее количество
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ?");
            $countStmt->execute([$userId]);
            $total = $countStmt->fetchColumn();
            
            $response = [
                'success' => true,
                'complaints' => $complaints,
                'page' => $page,
                'total' => $total,
                'has_more' => ($page * $limit) < $total,
                'cache' => false
            ];
            
            // Сохраняем в кэш
            if (!is_dir('cache')) mkdir('cache', 0777, true);
            file_put_contents($cacheFile, json_encode($response, JSON_UNESCAPED_UNICODE));
            
            echo compressOutput($response);
            
        } catch (PDOException $e) {
            echo json_encode(['error' => 'Ошибка базы данных']);
        }
        break;
        
    case 'get_complaint_detail':
        $complaintId = intval($_GET['id'] ?? 0);
        
        // Индивидуальный кэш для каждой жалобы
        $cacheKey = "api_complaint_{$complaintId}";
        $cacheFile = "cache/{$cacheKey}.json";
        $cacheTime = 600; // 10 минут
        
        if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTime)) {
            $response = json_decode(file_get_contents($cacheFile), true);
            $response['cache'] = true;
            echo compressOutput($response);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("
                SELECT 
                    complaint_id, complaint_topic, complaint_type,
                    violation_location, 
                    DATE_FORMAT(violation_date, '%d.%m.%Y') as violation_date,
                    violation_time,
                    car_number, violation_description,
                    photo, status,
                    DATE_FORMAT(created_at, '%d.%m.%Y %H:%i') as created_at
                FROM complaints 
                WHERE complaint_id = ? AND user_id = ?
            ");
            $stmt->execute([$complaintId, $userId]);
            $complaint = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($complaint) {
                // Декодируем фото
                $complaint['photos'] = json_decode($complaint['photo'] ?? '[]', true);
                unset($complaint['photo']);
                
                $response = ['success' => true, 'complaint' => $complaint, 'cache' => false];
                
                // Сохраняем в кэш
                file_put_contents($cacheFile, json_encode($response, JSON_UNESCAPED_UNICODE));
                
                echo compressOutput($response);
            } else {
                echo json_encode(['error' => 'Жалоба не найдена']);
            }
            
        } catch (PDOException $e) {
            echo json_encode(['error' => 'Ошибка базы данных']);
        }
        break;
        
    default:
        echo json_encode(['error' => 'Неизвестное действие']);
}
?>