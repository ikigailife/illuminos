<?php
require_once 'auth.php';

$error = '';

if ($_POST) {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($login) || empty($password)) {
        $error = 'Введите логин/email и пароль';
    } else {
        try {
            // Запрашиваем role вместе с другими данными
            $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$login, $login]);
            $user = $stmt->fetch();

            if ($user && verifyPassword($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'] ?? 'user';

                // 🔁 Редирект в зависимости от роли
                $adminPage = 'movies.php'; // ← УКАЖИТЕ ЗДЕСЬ ПРАВИЛЬНОЕ ИМЯ ФАЙЛА с админ-панелью!
                // Например: 'admin/movies.php', 'Search/index.php', 'index.php' — как у вас в проекте

                if ($_SESSION['role'] === 'admin') {
                    header('Location: ' . $adminPage);
                } else {
                    header('Location: index.php');
                }
                exit;
            } else {
                $error = 'Неверный логин или пароль';
            }
        } catch (Exception $e) {
            $error = 'Ошибка сервера'; // для продакшена — без деталей
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Вход</title>
    <style>
        body { font-family: sans-serif; max-width: 500px; margin: 40px auto; padding: 20px; }
        .error { color: red; }
        input { display: block; width: 100%; padding: 8px; margin: 8px 0; }
        button { padding: 10px 20px; background: #28a745; color: white; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <h2>Вход</h2>
    
    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="text" name="login" placeholder="Логин или email" required>
        <input type="password" name="password" placeholder="Пароль" required>
        <button type="submit">Войти</button>
    </form>

    <p><a href="register.php">Нет аккаунта? Зарегистрироваться</a></p>
</body>
</html>