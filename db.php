<?php
    $host = 'localhost';
    $db = 'mvd'; 
    $user = 'root'; 
    $pass = ''; 

    $charset = 'utf8mb4';
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset"; 
    $username = $user; 
    $password = $pass; 

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        echo "Ошибка подключения: " . $e->getMessage();
    }

?>