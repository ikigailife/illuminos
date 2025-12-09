<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../Authorization/index.php');
    exit;
}

$host = 'localhost';
$dbname = 'retflix';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("<p style='color:red'>Ошибка подключения к БД: " . $e->getMessage() . "</p>");
}

$user_id = (int)$_SESSION['user_id'];

// Загружаем избранные фильмы
$stmt = $pdo->prepare("
    SELECT m.* 
    FROM favorites f
    JOIN movies m ON f.movie_id = m.id
    WHERE f.user_id = ?
    ORDER BY f.added_at DESC
");
$stmt->execute([$user_id]);
$favoriteMovies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="../css/style.css" />
    <title>Моё избранное</title>
    <style>
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .favorites-header { text-align: center; margin: 30px 0; }
        .favorites-header h1 { color: #e53935; }
        .favorites-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        .favorite-card {
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .favorite-card:hover { transform: translateY(-5px); }
        .favorite-card img {
            width: 100%;
            height: 280px;
            object-fit: cover;
        }
        .card-content { padding: 12px; }
        .card-title { font-weight: bold; margin: 5px 0; font-size: 1.1em; }
        .card-year { color: #666; font-size: 0.9em; }
        .remove-btn {
            display: block;
            width: 100%;
            padding: 6px;
            background: #ff5252;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 8px;
        }
        .empty { text-align: center; padding: 40px; color: #777; }
    </style>
</head>
<body>
    <div class="container">
        <header style="text-align:center; margin-bottom:20px;">
            <a href="../page/Search/index.php" style="text-decoration:none; color:#007bff;">← Назад к фильмам</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <div style="position:fixed; top:10px; right:10px; background:#ffeb3b; padding:5px; border-radius:4px;">
                    ID: <?= $_SESSION['user_id'] ?>
                    <a href="../Auth/logout.php" style="margin-left:10px; color:#d32f2f;">Выйти</a>
                </div>
            <?php endif; ?>
        </header>

        <div class="favorites-header">
            <h1>❤️ Моё избранное</h1>
            <p>Фильмы, которые вы отметили как любимые</p>
        </div>

        <?php if (empty($favoriteMovies)): ?>
            <div class="empty">
                <h3>Пока пусто</h3>
                <p>Перейдите в <a href="../Search/index.php">каталог фильмов</a> и кликните на постер — чтобы добавить в избранное!</p>
            </div>
        <?php else: ?>
            <div class="favorites-grid">
                <?php foreach ($favoriteMovies as $movie): ?>
                    <div class="favorite-card">
                        <?php if (!empty($movie['poster_path'])): ?>
                            <img src="<?= htmlspecialchars($movie['poster_path']) ?>" 
                                 alt="<?= htmlspecialchars($movie['title']) ?>">
                        <?php else: ?>
                            <div style="background:#eee; width:100%; height:280px; display:flex;align-items:center;justify-content:center">
                                Нет постера
                            </div>
                        <?php endif; ?>
                        <div class="card-content">
                            <div class="card-title"><?= htmlspecialchars($movie['title']) ?></div>
                            <div class="card-year"><?= $movie['year'] ?> · <?= number_format($movie['rating'], 1) ?>/10</div>
                            <div><?= htmlspecialchars($movie['genres']) ?></div>
                            <button class="remove-btn" data-movie-id="<?= $movie['id'] ?>">Удалить из избранного</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Удаление из избранного
        document.querySelectorAll('.remove-btn').forEach(btn => {
            btn.addEventListener('click', async function() {
                const movieId = this.dataset.movieId;
                const card = this.closest('.favorite-card');

                if (!confirm('Удалить из избранного?')) return;

                try {
                    const res = await fetch('../Favorites/toggle_favorite.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'movie_id=' + encodeURIComponent(movieId)
                    });
                    const data = await res.json();

                    if (data.error) {
                        alert('Ошибка: ' + data.error);
                        return;
                    }

                    // Удаляем карточку
                    card.style.opacity = '0';
                    setTimeout(() => card.remove(), 300);

                    // Если все фильмы удалены — покажем "пусто"
                    if (document.querySelectorAll('.favorite-card').length === 1) {
                        setTimeout(() => location.reload(), 400);
                    }
                } catch (e) {
                    alert('Не удалось удалить: ' + e.message);
                }
            });
        });
    </script>
</body>
</html>