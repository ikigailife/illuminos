<?php
require_once 'auth.php';
requireAuth(); // ← проверяет, залогинен ли пользователь
?>



<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Личный кабинет</title>
</head>
<body>
    <h1>Привет, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>
    <p>Вы успешно вошли.</p>
    <p><a href="../page/Home/index.html">вернуться назад</a></p>
    <p><a href="logout.php">Выйти</a></p>
</body>
</html>