<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

// Подключение к БД (можно вынести в отдельный файл, но для простоты здесь)
$host = 'localhost';
$dbname = 'retflix';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Ошибка БД: ' . $e->getMessage()]);
    exit;
}

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Требуется авторизация']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$movie_id = (int)($_POST['movie_id'] ?? 0);

if ($movie_id <= 0) {
    echo json_encode(['error' => 'Некорректный ID фильма']);
    exit;
}

try {
    // Проверяем, есть ли уже в избранном
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND movie_id = ?");
    $stmt->execute([$user_id, $movie_id]);
    $exists = $stmt->fetchColumn();

    if ($exists) {
        // Удаляем из избранного
        $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND movie_id = ?")->execute([$user_id, $movie_id]);
        echo json_encode(['status' => 'removed', 'icon' => '♡', 'text' => 'В избранное']);
    } else {
        // Добавляем в избранное
        $pdo->prepare("INSERT INTO favorites (user_id, movie_id) VALUES (?, ?)")->execute([$user_id, $movie_id]);
        echo json_encode(['status' => 'added', 'icon' => '❤️', 'text' => 'В избранном']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => 'Ошибка: ' . $e->getMessage()]);
}