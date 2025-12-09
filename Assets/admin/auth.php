<?php
session_start();

// Подключение к БД
require_once 'config.php';

// Проверка авторизации
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

// Хеширование пароля (для регистрации)
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Проверка пароля (для входа)
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}
?>