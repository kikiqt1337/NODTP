<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin_login.php');
    exit;
}

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_user'])) {
        $user_id = (int)$_POST['user_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $_SESSION['message'] = "Пользователь успешно удален";
        } catch (PDOException $ex) {
            $_SESSION['error'] = "Ошибка при удалении пользователя: " . $e->getMessage();
        }
    }
    elseif (isset($_POST['delete_complaint'])) {
        $complaint_id = (int)$_POST['complaint_id'];
        try {
            $stmt = $pdo->prepare("SELECT photo FROM complaints WHERE complaint_id = ?");
            $stmt->execute([$complaint_id]);
            $complaint = $stmt->fetch();
            
            if ($complaint && !empty($complaint['photo'])) {
                $photos = explode(',', $complaint['photo']);
                foreach ($photos as $photo) {
                    if (file_exists($photo)) {
                        unlink($photo);
                    }
                }
            }
            $stmt = $pdo->prepare("DELETE FROM complaints WHERE complaint_id = ?");
            $stmt->execute([$complaint_id]);
            $_SESSION['message'] = "Жалоба успешно удалена";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Ошибка при удалении жалобы: " . $e->getMessage();
        }
    }
    elseif (isset($_POST['complaints'])) {
        $allowedStatuses = ['в обработке', 'отклонен', 'обработан'];
        
        foreach ($_POST['complaints'] as $complaint_id => $data) {
            $status = htmlspecialchars(trim($data['status']));
            
            if (!in_array($status, $allowedStatuses)) {
                $_SESSION['error'] = "Недопустимый статус жалобы";
                continue;
            }
            
            $stmt = $pdo->prepare("UPDATE complaints SET status = ? WHERE complaint_id = ?");
            $stmt->execute([$status, (int)$complaint_id]);
        }
        $_SESSION['message'] = "Статусы жалоб обновлены";
    }
    elseif (isset($_POST['reset_password'])) {
        $user_id = (int)$_POST['user_id'];
        if ($user_id <= 0) {
            $_SESSION['error'] = "Неверный ID пользователя";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
        
        $new_password = '11111111';
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        try {
            $check_stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ?");
            $check_stmt->execute([$user_id]);
            $user_exists = $check_stmt->fetch();
            
            if ($user_exists) {
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                $_SESSION['message'] = "Пароль пользователя ID $user_id сброшен. Новый пароль: $new_password";
            } else {
                $_SESSION['error'] = "Пользователь с ID $user_id не найден";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Ошибка при сбросе пароля: " . $e->getMessage();
        }
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

try {
    $stmt = $pdo->query("SELECT user_id, login, email, full_name FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->query("SELECT * FROM complaints ORDER BY created_at DESC");
    $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("DB Error: " . $e->getMessage());
    $_SESSION['error'] = "Ошибка при загрузке данных";
}

require_once("header.php");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/style/dashboard.css">
    <title>Админ-панель</title>
    <style>
        .delete-btn {
            background-color: #ff4444;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            margin: 2px;
        }
        .delete-btn:hover {
            background-color: #cc0000;
        }
        .action-cell {
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <a href="admin_login.php?logout=1" class="logout-btn">Выйти</a>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="message success"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="message error"><?= htmlspecialchars($_SESSION['error']) ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="users-section">
        <h2>Пользователи</h2>
        <div class="data-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 10%">ID</th>
                        <th style="width: 20%">Логин</th>
                        <th style="width: 25%">Email</th>
                        <th style="width: 25%">Полное имя</th>
                        <th style="width: 20%">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['user_id']) ?></td>
                            <td><?= htmlspecialchars($user['login']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= htmlspecialchars($user['full_name']) ?></td>
                            <td class="action-cell">
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?= htmlspecialchars($user['user_id']) ?>">
                                    <input type="hidden" name="delete_user" value="1">
                                    <button type="submit" class="delete-btn" 
                                            onclick="return confirm('Вы уверены, что хотите удалить этого пользователя?')">
                                        Удалить
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <form method="post">
        <h2>Жалобы</h2>
        <div class="data-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 5%">ID</th>
                        <th style="width: 10%">Тема</th>
                        <th style="width: 8%">Тип</th>
                        <th style="width: 8%">Место</th>
                        <th style="width: 8%">Дата</th>
                        <th style="width: 8%">Время</th>
                        <th style="width: 8%">Номер машины</th>
                        <th style="width: 10%">Описание</th>
                        <th style="width: 10%">Фото</th>
                        <th style="width: 15%">Статус</th>
                        <th style="width: 10%">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($complaints as $complaint): ?>
                        <tr>
                            <td><?= htmlspecialchars($complaint['complaint_id']) ?></td>
                            <td><?= htmlspecialchars($complaint['complaint_topic']) ?></td>
                            <td><?= htmlspecialchars($complaint['complaint_type']) ?></td>
                            <td><?= htmlspecialchars($complaint['violation_location']) ?></td>
                            <td><?= htmlspecialchars($complaint['violation_date']) ?></td>
                            <td><?= htmlspecialchars($complaint['violation_time']) ?></td>
                            <td><?= htmlspecialchars($complaint['car_number']) ?></td>
                            <td><?= htmlspecialchars($complaint['violation_description']) ?></td>
                            <td>
                                <?php if (!empty($complaint['photo'])): 
                                    $photos = explode(',', $complaint['photo']);
                                    foreach ($photos as $i => $photo): ?>
                                        <a href="<?= htmlspecialchars($photo) ?>" target="_blank">Фото <?= $i + 1 ?></a><br>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    Нет фото
                                <?php endif; ?>
                            </td>
                            <td>
                                <select name="complaints[<?= htmlspecialchars($complaint['complaint_id']) ?>][status]" style="width: 100%; padding: 5px;">
                                    <option value="в обработке" <?= $complaint['status'] === 'в обработке' ? 'selected' : '' ?>>В обработке</option>
                                    <option value="отклонен" <?= $complaint['status'] === 'отклонен' ? 'selected' : '' ?>>Отклонен</option>
                                    <option value="обработан" <?= $complaint['status'] === 'обработан' ? 'selected' : '' ?>>Обработан</option>
                                </select>
                            </td>
                            <td class="action-cell">
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="complaint_id" value="<?= htmlspecialchars($complaint['complaint_id']) ?>">
                                    <input type="hidden" name="delete_complaint" value="1">
                                    <button type="submit" class="delete-btn" 
                                            onclick="return confirm('Вы уверены, что хотите удалить эту жалобу?')">
                                        Удалить
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <button type="submit" class="save-btn">Сохранить изменения жалоб</button>
    </form>
    
    <div class="reset-form">
        <h2 class="reset-password-title">Сброс пароля пользователя</h2>
        <div class="reset-flex">
            <form method="post">
                <input type="number" name="user_id" class="reset-input" placeholder="ID пользователя" required>
                <input type="hidden" name="reset_password" value="1">
                <button type="submit" class="reset-btn">Сбросить пароль</button>
            </form>
        </div>
        <p><small>После сброса будет установлен временный пароль: 11111111</small></p>
    </div>
</body>
</html>

<?php
require_once("footer.php");
?>