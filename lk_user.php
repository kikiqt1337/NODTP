<?php
session_start();
require_once("header.php");
require_once 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}



function getPaginationParams() {
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? min(20, max(5, intval($_GET['limit']))) : 10;
    $offset = ($page - 1) * $limit;
    
    return [
        'page' => $page,
        'limit' => $limit,
        'offset' => $offset
    ];
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $user_id = $_SESSION['user']['user_id'] ?? null;
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if ($new_password !== $confirm_password) {
        $_SESSION['password_error'] = "Новый пароль и подтверждение не совпадают";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($current_password, $user['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                $_SESSION['password_success'] = "Пароль успешно изменен";
            } else {
                $_SESSION['password_error'] = "Неверный текущий пароль";
            }
        } catch (PDOException $e) {
            error_log("Password change error: " . $e->getMessage());
            $_SESSION['password_error'] = "Ошибка при изменении пароля";
        }
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}


$user_id = $_SESSION['user']['user_id'] ?? null;
$complaints = [];
$totalPages = 0;
$currentPage = 1;
$limit = 10;
$totalComplaints = 0;
$selectedStatus = $_GET['status'] ?? '';

if ($user_id) {
    try {
        $pagination = getPaginationParams();
        $currentPage = $pagination['page'];
        $limit = $pagination['limit'];
        $offset = $pagination['offset'];

        $countSql = "SELECT COUNT(*) as total FROM complaints WHERE user_id = :user_id";
        $sql = "SELECT complaint_id, complaint_topic, complaint_type, 
                       violation_location, violation_date, violation_time,
                       car_number, violation_description, photo, status, 
                       DATE_FORMAT(created_at, '%d.%m.%Y %H:%i') as formatted_date,
                       created_at
                FROM complaints 
                WHERE user_id = :user_id";
        if (!empty($selectedStatus)) {
            $countSql .= " AND status = :status";
            $sql .= " AND status = :status";
        }
       
        $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        
    
        $countStmt = $pdo->prepare($countSql);
        $countStmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        if (!empty($selectedStatus)) {
            $countStmt->bindParam(':status', $selectedStatus, PDO::PARAM_STR);
        }
        $countStmt->execute();
        $totalComplaints = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
       
        $totalPages = ceil($totalComplaints / $limit);
        
        // Корректируем текущую страницу
        if ($currentPage > $totalPages && $totalPages > 0) {
            $currentPage = $totalPages;
            $offset = ($currentPage - 1) * $limit;
        }
        
 
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        if (!empty($selectedStatus)) {
            $stmt->bindParam(':status', $selectedStatus, PDO::PARAM_STR);
        }
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $error_message = "Произошла ошибка при загрузке жалоб";
    }
}



$stats = ['pending' => 0, 'processed' => 0, 'rejected' => 0];
if ($user_id) {
    try {
        $statsSql = "SELECT 
                        SUM(CASE WHEN status = 'в обработке' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'обработан' THEN 1 ELSE 0 END) as processed,
                        SUM(CASE WHEN status = 'отклонен' THEN 1 ELSE 0 END) as rejected
                     FROM complaints 
                     WHERE user_id = :user_id";
        $statsStmt = $pdo->prepare($statsSql);
        $statsStmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $statsStmt->execute();
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Stats error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - <?= htmlspecialchars($_SESSION['user']['full_name'] ?? 'Пользователь') ?></title>
    <link rel="stylesheet" href="./assets/style/lk.css">
    <style>
        .complaints-list {
            margin-top: 20px;
        }
        
        .complaint-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .complaint-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .complaint-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .complaint-header h3 {
            margin: 0;
            color: #333;
            font-size: 1.2em;
        }
        
        .status-badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 500;
        }
        
        .status-badge.\в\ обработке {
            background: #fff3e0;
            color: #e65100;
        }
        
        .status-badge.обработан {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-badge.отклонен {
            background: #ffebee;
            color: #c62828;
        }
        
        .complaint-body {
            display: grid;
            gap: 15px;
        }
        
        .complaint-field {
            display: flex;
            align-items: baseline;
        }
        
        .field-label {
            min-width: 140px;
            font-weight: 600;
            color: #666;
        }
        
        .field-value {
            color: #333;
            flex: 1;
        }
        
        .complaint-datetime {
            display: flex;
            gap: 30px;
        }
        
        .photo-link {
            color: #1976d2;
            text-decoration: none;
            padding: 4px 12px;
            background: #e3f2fd;
            border-radius: 16px;
            transition: background 0.2s;
        }
        
        .photo-link:hover {
            background: #bbdefb;
        }
        
        .complaint-footer {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
            color: #999;
            font-size: 0.9em;
        }
        
        .no-complaints {
            text-align: center;
            padding: 50px 20px;
            background: #f5f5f5;
            border-radius: 12px;
            margin-top: 30px;
        }
        
        .no-complaints p {
            color: #666;
            margin-bottom: 20px;
        }
        
        .button {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 500;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102,126,234,0.4);
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-value {
            font-size: 2em;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9em;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin: 40px 0 20px;
        }
        
        .pagination a, .pagination span {
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            transition: background 0.2s;
        }
        
        .pagination a {
            background: white;
            color: #667eea;
            border: 1px solid #e0e0e0;
        }
        
        .pagination a:hover {
            background: #f5f5f5;
        }
        
        .pagination-current {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white !important;
            border: none;
        }
        
        .pagination-info {
            text-align: center;
            color: #999;
            font-size: 0.9em;
            margin-bottom: 40px;
        }
        
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .filter-form {
            display: flex;
            gap: 20px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            color: #666;
            font-weight: 500;
        }
        
        .filter-select {
            width: 100%;
            padding: 10px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background: white;
            color: #333;
        }
        
        .filter-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-filter, .btn-reset {
            padding: 10px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-filter {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-reset {
            background: #f5f5f5;
            color: #666;
        }
        
        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102,126,234,0.4);
        }
        
        .btn-reset:hover {
            background: #e0e0e0;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 30px;
            border-radius: 16px;
            width: 90%;
            max-width: 500px;
            position: relative;
            animation: slideIn 0.3s;
        }
        
        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .close-modal {
            position: absolute;
            right: 25px;
            top: 15px;
            font-size: 28px;
            font-weight: bold;
            color: #999;
            cursor: pointer;
            transition: color 0.2s;
        }
        
        .close-modal:hover {
            color: #333;
        }
        
        .modal-header {
            margin-bottom: 25px;
        }
        
        .modal-title {
            color: #333;
            font-size: 1.5em;
            margin: 0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #666;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.2s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .password-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .password-actions button {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        
        .alert-error {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #c62828;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }
    </style>
</head>
<body>
    <header class="user-header">
        <h1 class="user-greeting"><?= htmlspecialchars($_SESSION['user']['full_name'] ?? 'Пользователь') ?></h1>
        <div class="header-actions">
            <button onclick="openModal('passwordModal')" class="logout-button">Сменить пароль</button>
            <a href="logout.php" class="logout-button">Выйти</a>
        </div>
    </header>

  
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Смена пароля</h2>
                <span class="close-modal" onclick="closeModal('passwordModal')">&times;</span>
            </div>
            
            <?php if (isset($_SESSION['password_error'])): ?>
                <div class="alert alert-error"><?= $_SESSION['password_error'] ?></div>
                <?php unset($_SESSION['password_error']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['password_success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['password_success'] ?></div>
                <?php unset($_SESSION['password_success']); ?>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="current_password">Текущий пароль:</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label for="new_password">Новый пароль:</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Подтвердите новый пароль:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <div class="password-actions">
                    <button type="button" class="logout-button" onclick="closeModal('passwordModal')">Отмена</button>
                    <button type="submit" name="change_password" class="logout-button">Сменить пароль</button>
                </div>
            </form>
        </div>
    </div>

    <main class="container">
     
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-value"><?= $totalComplaints ?></div>
                <div class="stat-label">Всего жалоб</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['pending'] ?? 0 ?></div>
                <div class="stat-label">В обработке</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['processed'] ?? 0 ?></div>
                <div class="stat-label">Обработано</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['rejected'] ?? 0 ?></div>
                <div class="stat-label">Отклонено</div>
            </div>
        </div>

     
        <div class="filter-section">
            <form method="GET" action="" class="filter-form">
                <div class="filter-group">
                    <label for="status">Фильтр по статусу:</label>
                    <select name="status" id="status" class="filter-select">
                        <option value="">Все жалобы</option>
                        <option value="в обработке" <?= $selectedStatus === 'в обработке' ? 'selected' : '' ?>>В обработке</option>
                        <option value="обработан" <?= $selectedStatus === 'обработан' ? 'selected' : '' ?>>Обработаны</option>
                        <option value="отклонен" <?= $selectedStatus === 'отклонен' ? 'selected' : '' ?>>Отклонены</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="limit">Записей на странице:</label>
                    <select name="limit" id="limit" class="filter-select">
                        <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10</option>
                        <option value="20" <?= $limit == 20 ? 'selected' : '' ?>>20</option>
                        <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
                    </select>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn-filter">Применить</button>
                    <?php if (!empty($selectedStatus) || $limit != 10): ?>
                        <a href="?" class="btn-reset">Сбросить</a>
                    <?php endif; ?>
                </div>
                
                <input type="hidden" name="page" value="1">
            </form>
        </div>

        <h2 class="section-title">Мои жалобы</h2>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?= $error_message ?></div>
        <?php endif; ?>

        <?php if (empty($complaints)): ?>
            <div class="no-complaints">
                <p>У вас пока нет поданных жалоб.</p>
                <a href="new_complaint.php" class="button">Подать новую жалобу</a>
            </div>
        <?php else: ?>
            <div class="complaints-list">
                <?php foreach ($complaints as $complaint): ?>
                    <article class="complaint-card">
                        <header class="complaint-header">
                            <h3>Жалоба №<?= htmlspecialchars($complaint['complaint_id']) ?></h3>
                            <span class="status-badge <?= htmlspecialchars($complaint['status']) ?>">
                                <?= htmlspecialchars($complaint['status']) ?>
                            </span>
                        </header>

                        <div class="complaint-body">
                            <div class="complaint-field">
                                <span class="field-label">Тема:</span>
                                <span class="field-value"><?= htmlspecialchars($complaint['complaint_topic']) ?></span>
                            </div>

                            <div class="complaint-field">
                                <span class="field-label">Тип:</span>
                                <span class="field-value"><?= htmlspecialchars($complaint['complaint_type']) ?></span>
                            </div>

                            <div class="complaint-field">
                                <span class="field-label">Место нарушения:</span>
                                <span class="field-value"><?= htmlspecialchars($complaint['violation_location']) ?></span>
                            </div>

                            <div class="complaint-datetime">
                                <div class="complaint-field">
                                    <span class="field-label">Дата:</span>
                                    <span class="field-value">
                                        <?= date('d.m.Y', strtotime($complaint['violation_date'])) ?>
                                    </span>
                                </div>
                                <div class="complaint-field">
                                    <span class="field-label">Время:</span>
                                    <span class="field-value"><?= htmlspecialchars($complaint['violation_time']) ?></span>
                                </div>
                            </div>

                            <div class="complaint-field">
                                <span class="field-label">Номер автомобиля:</span>
                                <span class="field-value"><?= htmlspecialchars($complaint['car_number']) ?></span>
                            </div>

                            <div class="complaint-field">
                                <span class="field-label">Описание:</span>
                                <p class="field-value"><?= nl2br(htmlspecialchars($complaint['violation_description'])) ?></p>
                            </div>

                            <?php 
                            $photos = json_decode($complaint['photo'] ?? '[]', true);
                            if (!empty($photos)): 
                            ?>
                                <div class="complaint-field">
                                    <span class="field-label">Фото:</span>
                                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                        <?php foreach ($photos as $index => $photo): ?>
                                            <a href="<?= htmlspecialchars($photo) ?>" 
                                               target="_blank" 
                                               class="photo-link">
                                                Фото <?= $index + 1 ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <footer class="complaint-footer">
                            <small>Подана: <?= htmlspecialchars($complaint['formatted_date'] ?? $complaint['created_at']) ?></small>
                        </footer>
                    </article>
                <?php endforeach; ?>
            </div>

      
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($currentPage > 1): ?>
                        <a href="?page=<?= $currentPage - 1 ?>&limit=<?= $limit ?><?= !empty($selectedStatus) ? '&status=' . urlencode($selectedStatus) : '' ?>" class="pagination-prev">«</a>
                    <?php endif; ?>
                    
                    <?php
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($totalPages, $currentPage + 2);
                    
                    for ($i = $startPage; $i <= $endPage; $i++):
                    ?>
                        <?php if ($i == $currentPage): ?>
                            <span class="pagination-current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>&limit=<?= $limit ?><?= !empty($selectedStatus) ? '&status=' . urlencode($selectedStatus) : '' ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($currentPage < $totalPages): ?>
                        <a href="?page=<?= $currentPage + 1 ?>&limit=<?= $limit ?><?= !empty($selectedStatus) ? '&status=' . urlencode($selectedStatus) : '' ?>" class="pagination-next">»</a>
                    <?php endif; ?>
                </div>
                
                <div class="pagination-info">
                    Показано <?= count($complaints) ?> из <?= $totalComplaints ?> жалоб
                    <?php if (!empty($selectedStatus)): ?>
                        со статусом "<?= htmlspecialchars($selectedStatus) ?>"
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <script>
        function openModal(id) {
            document.getElementById(id).style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
            document.body.style.overflow = '';
        }

        function switchModals(closeId, openId) {
            closeModal(closeId);
            openModal(openId);
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                document.body.style.overflow = '';
            }
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    if (modal.style.display === 'block') {
                        modal.style.display = 'none';
                        document.body.style.overflow = '';
                    }
                });
            }
        });

        
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.style.display = 'none', 500);
            });
        }, 5000);
    </script>

    <?php require_once("footer.php") ?>
</body>
</html>