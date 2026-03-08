<?php
session_start();
require_once 'db.php';


header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");


function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}


function checkRateLimit($action, $maxAttempts = 5, $timeWindow = 900) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $key = "rate_limit_{$action}_{$ip}";
    
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = [
            'attempts' => 1,
            'first_attempt' => time()
        ];
        return true;
    }
    
    $data = $_SESSION[$key];
    
    if (time() - $data['first_attempt'] > $timeWindow) {
        $_SESSION[$key] = [
            'attempts' => 1,
            'first_attempt' => time()
        ];
        return true;
    }
    
    if ($data['attempts'] >= $maxAttempts) {
        return false;
    }
    
    $_SESSION[$key]['attempts']++;
    return true;
}

unset($_SESSION['errors']);
unset($_SESSION['success']);
unset($_SESSION['registration_errors']);
unset($_SESSION['login_errors']);
unset($_SESSION['reset_errors']);
unset($_SESSION['reset_success']);

function validatePassword($password) {
    $errors = [];
    if (strlen($password) < 8) {
        $errors[] = "Пароль должен содержать не менее 8 символов.";
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Пароль должен содержать хотя бы одну заглавную букву.";
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Пароль должен содержать хотя бы одну строчную букву.";
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Пароль должен содержать хотя бы одну цифру.";
    }
    return $errors;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $_SESSION['errors'] = ["Недействительный CSRF-токен. Обновите страницу и попробуйте снова."];
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
    

    if ($_POST['action'] === 'register') {
        
        if (!checkRateLimit('register', 3, 3600)) {
            $_SESSION['registration_errors'] = ["Слишком много попыток регистрации. Попробуйте через час."];
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
        
        $login = trim($_POST['register_login'] ?? '');
        $password = $_POST['register_password'] ?? '';
        $repeatPassword = $_POST['register_repeat_pass'] ?? '';
        $email = trim($_POST['register_email'] ?? '');
        $full_name = trim($_POST['register_user_name'] ?? '');
        
        $errors = [];
        
 
        if (empty($login)) {
            $errors[] = "Логин не может быть пустым.";
        } elseif (strlen($login) < 5) {
            $errors[] = "Логин должен содержать не менее 5 символов.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $login)) {
            $errors[] = "Логин может содержать только буквы, цифры и знак подчеркивания.";
        }
        

        $passwordErrors = validatePassword($password);
        $errors = array_merge($errors, $passwordErrors);
        
        if ($password !== $repeatPassword) {
            $errors[] = "Пароли не совпадают.";
        }
        
        // Валидация email
        if (empty($email)) {
            $errors[] = "Email не может быть пустым.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Некорректный email.";
        }
        
        // Валидация ФИО
        if (empty($full_name)) {
            $errors[] = "ФИО не может быть пустым.";
        } elseif (strlen($full_name) < 3) {
            $errors[] = "ФИО должно содержать не менее 3 символов.";
        }
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("SELECT user_id FROM users WHERE login = ? OR email = ?");
                $stmt->execute([$login, $email]);
                if ($stmt->fetch()) {
                    $errors[] = "Логин или email уже заняты.";
                }
            } catch (PDOException $e) {
                error_log("Registration check error: " . $e->getMessage());
                $errors[] = "Ошибка при проверке данных.";
            }
        }
        
        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            try {
                $stmt = $pdo->prepare("INSERT INTO users (login, password, email, full_name, created_at) VALUES (?, ?, ?, ?, NOW())");
                if ($stmt->execute([$login, $hashedPassword, $email, $full_name])) {
                    $_SESSION['success'] = "Регистрация прошла успешно! Теперь вы можете войти.";
                } else {
                    $errors[] = "Ошибка при регистрации.";
                }
            } catch (PDOException $e) {
                error_log("Registration error: " . $e->getMessage());
                $errors[] = "Ошибка при регистрации.";
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['registration_errors'] = $errors;
        }
    }
    

    elseif ($_POST['action'] === 'login') {
        
        if (!checkRateLimit('login', 5, 900)) {
            $_SESSION['login_errors'] = ["Слишком много неудачных попыток входа. Попробуйте через 15 минут."];
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
        
        $login = trim($_POST['login_login'] ?? '');
        $password = $_POST['login_password'] ?? '';
        
        $errors = [];
        
        if (empty($login)) {
            $errors[] = "Логин не может быть пустым.";
        }
        if (empty($password)) {
            $errors[] = "Пароль не может быть пустым.";
        }
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ? OR email = ?");
                $stmt->execute([$login, $login]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user && password_verify($password, $user['password'])) {
     
                    if (isset($user['temp_password']) && $user['temp_password'] == 1) {
                        $_SESSION['force_password_change'] = true;
                    }
                    
                    session_regenerate_id(true); 
                    $_SESSION['user'] = $user;
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['login_time'] = time();
                    
           
                    $ip = $_SERVER['REMOTE_ADDR'];
                    unset($_SESSION["rate_limit_login_{$ip}"]);
                    
                } else {
                    $errors[] = "Неверный логин или пароль.";
                }
            } catch (PDOException $e) {
                error_log("Login error: " . $e->getMessage());
                $errors[] = "Ошибка при входе в систему.";
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['login_errors'] = $errors;
        }
    }
    

    elseif ($_POST['action'] === 'reset_password') {
        
        if (!checkRateLimit('reset', 3, 3600)) {
            $_SESSION['reset_errors'] = ["Слишком много попыток сброса пароля. Попробуйте через час."];
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
        
        $login = trim($_POST['reset_login'] ?? '');
        
        if (empty($login)) {
            $_SESSION['reset_errors'] = ["Логин или email не может быть пустым."];
        } else {
            try {
                $stmt = $pdo->prepare("SELECT user_id, email FROM users WHERE login = ? OR email = ?");
                $stmt->execute([$login, $login]);
                $user = $stmt->fetch();
                
                if ($user) {
   
                    $temp_password = bin2hex(random_bytes(4)) . rand(1000, 9999); 
                    $hashed_password = password_hash($temp_password, PASSWORD_BCRYPT, ['cost' => 12]);
                    
                    $update_stmt = $pdo->prepare("UPDATE users SET password = ?, temp_password = 1 WHERE user_id = ?");
                    $update_stmt->execute([$hashed_password, $user['user_id']]);
                    

                    $_SESSION['reset_success'] = "Пароль сброшен.";
                    
                    // Логируем сброс пароля
                    error_log("Password reset for user ID: " . $user['user_id']);
                    
                } else {
                    
                    $_SESSION['reset_success'] = "Если указанный логин или email существует, инструкции по сбросу пароля будут отправлены.";
                }
            } catch (PDOException $e) {
                error_log("Password reset error: " . $e->getMessage());
                $_SESSION['reset_errors'] = ["Ошибка при сбросе пароля."];
            }
        }
    }
    
    // Генерируем новый CSRF-токен после POST-запроса
    generateCSRFToken();
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ============== ГЕНЕРАЦИЯ CSRF-ТОКЕНА ==============
$csrf_token = generateCSRFToken();

// ============== ЗАГРУЗКА ПОСЛЕДНИХ ПРОИСШЕСТВИЙ ==============
$incidents = [];
try {
    // Используем подготовленное выражение даже без пользовательского ввода
    $sql = "SELECT complaint_id, complaint_topic, photo FROM complaints 
            WHERE photo IS NOT NULL AND photo != '' AND photo != '[]'
            ORDER BY complaint_id DESC LIMIT 4";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Обрабатываем JSON-массивы фотографий
    foreach ($incidents as &$incident) {
        if (!empty($incident['photo'])) {
            $photos = json_decode($incident['photo'], true);
            if (is_array($photos) && !empty($photos)) {
                $incident['photo'] = $photos[0]; // Берем первое фото
            }
        }
    }
} catch (PDOException $e) {
    error_log("Incidents load error: " . $e->getMessage());
    $_SESSION['errors'][] = "Ошибка при загрузке данных.";
}

// ============== ПРОВЕРКА АВТОРИЗАЦИИ ==============
$is_logged_in = isset($_SESSION['user']);
$current_user = $_SESSION['user'] ?? null;

require_once("header.php");
?>

<?php if (!empty($_SESSION['success'])): ?>
    <div class="success-message">
        <?= htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if (!empty($_SESSION['errors'])): ?>
    <div class="error-messages">
        <?php foreach ($_SESSION['errors'] as $error): ?>
            <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="bigPicture">
    <div class="background">
        <div class="PicContent">
            <h1 class="picTitle">Сделай дороги безопаснее</h1>
            <div class="report_flexbox">
                <?php if ($is_logged_in): ?>
                    <a href="form.php" class="Report" id="ReportLink">Зафиксировать</a>
                <?php else: ?>
                    <p class="register_pls">Зарегистрируйтесь, чтобы фиксировать нарушения</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="latestEvents">
    <div class="container">
        <h1 class="Section_title">Последние происшествия</h1>
        <div class="Events_blocks">
            <?php if (!empty($incidents)): ?>
                <?php foreach ($incidents as $incident): ?>
                    <div class="Event_block">
                        <?php if (!empty($incident['photo'])): ?>
                            <img src="<?= htmlspecialchars($incident['photo'], ENT_QUOTES, 'UTF-8') ?>" 
                                 class="situation_img" 
                                 alt="<?= htmlspecialchars($incident['complaint_topic'] ?? 'Фото нарушения', ENT_QUOTES, 'UTF-8') ?>"
                                 loading="lazy">
                        <?php else: ?>
                            <div class="no-photo">Нет фото</div>
                        <?php endif; ?>
                        <div class="block_title">
                            <?= htmlspecialchars($incident['complaint_topic'] ?? 'Без темы', ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Происшествия пока не добавлены.</p>
            <?php endif; ?>
        </div>
        <div class="lastEvent_button">
            <a href="allReport.php" class="MoreEvent">Посмотреть еще</a>
        </div>
    </div>
</section>

<section class="ForWhat" id="ForWhat">
    <div class="container">
        <h1 class="Section_title">Зачем это нужно</h1>
        <div class="Info_blocks">
            <div class="info_block">
                <img src="assets/icon/deff/security.png" class="situation_img" alt="Повышение безопасности" loading="lazy">
                <div class="block_title">Повышение безопасности на дороге</div>
            </div>
            <div class="info_block">
                <img src="assets/icon/deff/stop.png" class="situation_img" alt="Ответственное отношение" loading="lazy">
                <div class="block_title">Ответственное отношение к ПДД</div>
            </div>              
            <div class="info_block">
                <img src="assets/icon/deff/police.png" class="situation_img" alt="Улучшение работы ГИБДД" loading="lazy">
                <div class="block_title">Улучшение работы ГИБДД</div>
            </div>
            <div class="info_block">
                <img src="assets/icon/deff/blank.png" class="situation_img" alt="Упрощение подачи жалоб" loading="lazy">
                <div class="block_title">Упрощение подачи жалоб</div>
            </div>
        </div>
    </div>
</section>

<section class="HowReport">
    <div class="HowReportContent">
        <h1 class="Section_title">4 Простых Шага</h1>
        <div class="ReportSteps">
            <div class="report_step">
                <div class="step-number">1</div>
                <div class="report_step_info">Соберите данные о нарушении</div>
            </div>
            <div class="report_step">
                <div class="step-number">2</div>
                <div class="report_step_info">Войдите или зарегистрируйтесь на сайте</div>
            </div>
            <div class="report_step">
                <div class="step-number">3</div>
                <div class="report_step_info">Заполните форму жалобы</div>
            </div>
            <div class="report_step">
                <div class="step-number">4</div>
                <div class="report_step_info">Узнайте статус вашей жалобы в личном кабинете</div>
            </div>
        </div>
        <div class="report_button_block">
            <a href="form.php" class="Report_button">Начать сейчас</a>
        </div>
    </div>
</section>

<section class="whatFixs" id="WhatFix">
    <div class="whatFix">
        <h1 class="Section_title">Что фиксировать</h1>
        <details>
            <summary class="fix_summary">Парковка <span style="font-size: 14px;">(нажмите, чтобы узнать подробнее)</span></summary>
            <p class="details_li">Парковка на тротуаре.</p>
            <p class="details_li">Парковка на газонах или в зонах зеленых насаждений.</p>
            <p class="details_li">Парковка без специального разрешения на местах для инвалидов.</p>
            <p class="details_li">Парковка на пешеходном переходе или в непосредственной близости к нему.</p>
            <p class="details_li">Парковка менее чем за 5 метров от входа в здание.</p>
            <p class="details_li">Парковка в местах со знаком "Парковка запрещена".</p>
            <p class="details_li">Длительная стоянка на коммерческой территории.</p>
            <p class="details_li">Нарушение временных ограничений на парковку.</p>
            <p class="details_li">Неправильная парковка под углом вне разметки.</p>
        </details>
        <details>
            <summary class="fix_summary">Обгон</summary>
            <p class="details_li">Обгон на перекрестках.</p>
            <p class="details_li">Обгон на пешеходных переходах.</p>
            <p class="details_li">Обгон на участках со сплошной линией разметки.</p>
            <p class="details_li">Обгон без безопасной дистанции.</p>
            <p class="details_li">Обгон при недостаточной видимости.</p>
            <p class="details_li">Обгон с превышением скорости.</p>
            <p class="details_li">Обгон по правой стороне.</p>
            <p class="details_li">Неподача сигнала поворота при обгоне.</p>
            <p class="details_li">Обгон, запрещенный для грузовых автомобилей.</p>
            <p class="details_li">Обгон в условиях затора.</p>
        </details>
        <details>
            <summary class="fix_summary">ДТП</summary>
            <p class="details_li">Небольшие столкновения.</p>
            <p class="details_li">Ущерб в виде царапин и вмятин.</p>
            <p class="details_li">Столкновения с серьезными повреждениями.</p>
            <p class="details_li">ДТП с пострадавшими или погибшими.</p>
            <p class="details_li">Наезд на пешехода на переходе.</p>
            <p class="details_li">Наезд на пешехода вне перехода.</p>
            <p class="details_li">Столкновения с велосипедистами.</p>
            <p class="details_li">ДТП с участием мотоциклистов.</p>
            <p class="details_li">Массовые ДТП с тремя и более авто.</p>
            <p class="details_li">Аварии на парковках.</p>
            <p class="details_li">Обгон, ставший причиной аварии.</p>
        </details>
        <details>
            <summary class="fix_summary">Прочие нарушения ПДД</summary>
            <p class="details_li">Неправильный проезд перекрестков.</p>
            <p class="details_li">Нарушение правил поворота.</p>
            <p class="details_li">Использование телефона за рулем.</p>
            <p class="details_li">Превышение скорости.</p>
            <p class="details_li">Выезд на встречную полосу.</p>
            <p class="details_li">Неправильное использование световых приборов.</p>
            <p class="details_li">Несоблюдение безопасной дистанции.</p>
        </details>
    </div>    
</section>

<script>
    // Безопасная передача данных из PHP в JavaScript
    var userIsLoggedIn = <?= $is_logged_in ? 'true' : 'false' ?>;
    
    // CSRF-токен для AJAX-запросов
    var csrfToken = '<?= $csrf_token ?>';
</script>

<?php require_once("footer.php"); ?>