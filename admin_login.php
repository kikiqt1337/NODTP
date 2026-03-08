<?php
  session_start();
  require_once 'db.php';

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $adminLogin = $_POST['adminLogin'] ?? '';
      $adminPassword = $_POST['adminPassword'] ?? '';
      $stmt = $pdo->prepare('SELECT * FROM admin WHERE adminLogin = :login');
      $stmt->execute([':login' => $adminLogin]);
      $admin = $stmt->fetch(PDO::FETCH_ASSOC);
      if ($admin && isset($admin['adminPassword']) && $admin['adminPassword'] === $adminPassword) {
          $_SESSION['admin_logged_in'] = true;
          header('Location: dashboard.php');
          exit;
      } else {
          $error = 'Неверный логин или пароль';
      }
  }
?>
<!DOCTYPE html>
  <html lang="ru">
  <head>
    <meta charset="UTF-8"/> 
      <title>Вход в админ-панель</title>
    <style>
      body {
        margin: 0;
        padding: 0;
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        background-color: #f0f0f0; 
        font-family: Arial, sans-serif;
      }

      .container {
        border: 2px solid #333; 
        padding: 40px;
        border-radius: 10px;
        background-color: #fff; 
        width: 350px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        text-align: center;
      }

      h2 {
        font-size: 28px;
        font-weight: bold;
        margin-bottom: 30px;
      }

      label {
        display: block;
        margin-bottom: 15px;
        font-size: 16px;
        position: relative;
      }

      /* Внутри label разместим плейсхолдеры, чтобы они выглядели как подсказки внутри поля */
      input[type="text"],
      input[type="password"] {
        width: 100%;
        padding: 10px;
        font-size: 16px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
      }

      button {
        width: 100%;
        margin-top: 20px;
        padding: 12px;
        font-size: 16px;
        font-weight: bold;
        color: #fff;
        background-color: #403866; /* цвет кнопки */
        border: none;
        border-radius: 4px;
        cursor: pointer;
        transition: background-color 0.3s;
      }

      button:hover {
        background-color: #30264e; /* чуть темнее при наведении */
      }
    </style>
  </head>
  <body>
    <div class="container">
      <h2>Вход в админ-панель</h2>
      <?php if (isset($error)): ?>
        <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
      <?php endif; ?>
    <form method="POST">
        <label>
            <input type="text" name="adminLogin" placeholder="Логин" required>
        </label>
        <label>
            <input type="password" name="adminPassword" placeholder="Пароль" required>
        </label>
        <button type="submit">Войти</button>
    </form>
    </div>
  </body>
</html>