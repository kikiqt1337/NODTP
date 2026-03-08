<?php
    

    $isLoggedIn = false; 
    if (isset($_SESSION['user_id'])) {
        $isLoggedIn = true;
    }
?>
<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="assets/style/style.css">
        <link rel="shortcut icon" href="assets/icon/logo/bold_o.svg" />
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Roboto+Slab:wght@100..900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
        <title>NO DTP</title>
    </head>
    <body>
    <header>    
        <div class="logo">
            <a href="index.php">
                <img src="assets/icon/logo/bold-Logo.svg" alt="Логотип">
            </a>
        </div>
        
        <div class="header_nav">
            <div class="nav_items">
                <a href="#ForWhat" class="header_a">Зачем это нужно</a>
            </div>
            <div class="nav_items">
                <a href="#WhatFix" class="header_a">Что фиксировать</a>
            </div>
            <div class="nav_items">
                <a href="allReport.php" class="header_a">Все нарушения</a>
            </div>
            <div class="nav_items">
                <a href="about.php" class="header_a">О нас</a>
            </div>
        </div>
    
        <div class="user_block">
            <?php if (isset($_SESSION['user'])): ?>
                <button class="main_button" onclick="window.location.href='lk_user.php'">Личный кабинет</button>
            <?php else: ?>
                <button class="main_button" onclick="openModal('registerModal')">Зарегистрироваться</button>
                
                <!-- Модальное окно регистрации -->
                <div id="registerModal" class="modal" style="display:none;">
                    <div class="modal-content">
                        <div>
                            <span class="close" onclick="closeModal('registerModal')">×</span>
                        </div>
                        <h2 class="register_title">Регистрация</h2>
                        <form action="index.php" method="POST">
                            <input type="hidden" name="action" value="register">
                            <input type="text" placeholder="Логин" name="register_login" required minlength="5"><br>
                            <input type="password" placeholder="Пароль" name="register_password" required minlength="8"><br>
                            <input type="password" placeholder="Повторите пароль" name="register_repeat_pass" required minlength="8"><br>
                            <input type="email" placeholder="Почта" name="register_email" required><br>
                            <?php if (!empty($_SESSION['registration_errors'])): ?>
                                <div class="error_messages">
                                    <ul>
                                        <?php foreach ($_SESSION['registration_errors'] as $error): ?>
                                            <li><?= htmlspecialchars($error) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <?php unset($_SESSION['registration_errors']); ?>
                            <?php endif; ?>
                            <input type="text" placeholder="ФИО" name="register_user_name" required minlength="3"><br>
                            <button type="submit" class="register_button">Зарегистрироваться</button>
                        </form>
                        <button onclick="switchModals('registerModal', 'loginModal')" class="swap_modal">Уже есть аккаунт?</button>
                    </div>
                </div>
                
                <!-- Модальное окно входа -->
                <div id="loginModal" class="modal" style="display:none;">
                    <div class="modal-content">
                        <span class="close" onclick="closeModal('loginModal')">×</span>
                        <h2 class="register_title">Вход</h2>
                        <form action="index.php" method="POST">
                            <input type="hidden" name="action" value="login">
                            <input type="text" placeholder="Логин" name="login_login" required><br>
                            <input type="password" placeholder="Пароль" name="login_password" required><br>
                            <a href="#" onclick="switchModals('loginModal', 'resetModal')" class="forgot-password">Забыли пароль?</a><br>
                            <?php if (!empty($_SESSION['login_errors'])): ?>
                                <div class="error_messages">
                                    <ul>
                                        <?php foreach ($_SESSION['login_errors'] as $error): ?>
                                            <li><?= htmlspecialchars($error) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <?php unset($_SESSION['login_errors']); ?>
                            <?php endif; ?>
                            <button type="submit" class="register_button">Войти</button>
                        </form>
                        <button onclick="switchModals('loginModal', 'registerModal')" class="swap_modal">Нет аккаунта?</button>
                    </div>
                </div>
                
                <!-- Модальное окно восстановления пароля -->
                <div id="resetModal" class="modal" style="display:none;">
                    <div class="modal-content">
                        <span class="close" onclick="closeModal('resetModal')">×</span>
                        <h2 class="register_title">Восстановление пароля</h2>
                        <form action="index.php" method="POST">
                            <input type="hidden" name="action" value="reset_password">
                            <input type="text" placeholder="Введите ваш логин" name="reset_login" required><br>
                            <?php if (!empty($_SESSION['reset_errors'])): ?>
                                <div class="error_messages">
                                    <ul>
                                        <?php foreach ($_SESSION['reset_errors'] as $error): ?>
                                            <li><?= htmlspecialchars($error) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <?php unset($_SESSION['reset_errors']); ?>
                            <?php endif; ?>
                            <?php if (!empty($_SESSION['reset_success'])): ?>
                                <div class="success_messages">
                                    <p><?= htmlspecialchars($_SESSION['reset_success']) ?></p>
                                </div>
                                <?php unset($_SESSION['reset_success']); ?>
                            <?php endif; ?>
                            <button type="submit" class="register_button">Продолжить</button>
                        </form>
                        <button onclick="switchModals('resetModal', 'loginModal')" class="swap_modal">Вернуться к входу</button>
                    </div>
                </div>
    <?php endif; ?>
</div>

    </div>
    </header>
