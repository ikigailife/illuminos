<?php
session_start();

// === Подключение к БД ===
$host = 'localhost';
$dbname = 'retflix'; // ← замени на имя твоей БД
$username = 'root';    // ← твой пользователь MySQL
$password = '';        // ← пароль (если есть)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("<p style='color:red'>Ошибка подключения к БД: " . $e->getMessage() . "</p>");
}

// === Обработка добавления фильма (только POST и для админов) ===
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_movie'])) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        $message = '<p style="color:red">Только администратор может добавлять фильмы.</p>';
    } else {
        $title = trim($_POST['title'] ?? '');
        $year = (int)($_POST['year'] ?? 0);
        $genres = trim($_POST['genres'] ?? '');
        $rating = (float)($_POST['rating'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $poster_path = trim($_POST['poster_path'] ?? '');

        if (empty($title) || $year < 1800 || $year > 2100) {
            $message = '<p style="color:red">Название и корректный год обязательны.</p>';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO movies (title, year, genres, rating, description, poster_path) 
                                       VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $year, $genres, $rating, $description, $poster_path]);
                $message = '<p style="color:green">✅ Фильм добавлен!</p>';
            } catch (Exception $e) {
                $message = '<p style="color:red">Ошибка: ' . $e->getMessage() . '</p>';
            }
        }
    }
}

// === Обработка удаления фильма ===
if (isset($_GET['delete_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    $id = (int)$_GET['delete_id'];
    $pdo->prepare("DELETE FROM movies WHERE id = ?")->execute([$id]);
    header('Location: ' . $_SERVER['PHP_SELF']); // редирект для предотвращения повторного удаления
    exit;
}


// === Загрузка фильмов (с сортировкой по году, новое — сверху) ===
$stmt = $pdo->query("SELECT * FROM movies ORDER BY year DESC, title ASC");
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <div class="admin-panel">
        <!-- форма -->
    </div>
<?php endif; ?>


<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <a href="?delete_id=<?= $movie['id'] ?>" 
       class="delete-btn"
       onclick="return confirm('Удалить «<?= addslashes(htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8')) ?>»?')">
        ❌ Удалить
    </a>
<?php endif; ?>


<?php if (isset($_SESSION['role'])): ?>
    <div style="position:fixed; top:10px; right:10px; background:#ffeb3b; padding:5px; border-radius:4px;">
        Роль: <?= htmlspecialchars($_SESSION['role']) ?> | ID: <?= $_SESSION['user_id'] ?>
    </div>
<?php endif; ?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="../../css/style.css" />
    <link rel="stylesheet" href="../../css/Search.css" />
    <title>Поиск фильмов</title>
    <style>
        /* Доп. стили для формы и уведомлений */
        .admin-panel { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .admin-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-top: 10px; }
        .admin-form input, .admin-form textarea, .admin-form button {
            padding: 8px; border: 1px solid #ccc; border-radius: 4px;
        }
        .movie-card .delete-btn {
            color: #dc3545; text-decoration: underline; font-size: 0.9em;
            background: none; border: none; cursor: pointer;
            margin-top: 5px; padding: 0;
        }
        .notification { margin: 10px 0; }
        .sort { display: flex; flex-wrap: wrap; gap: 10px; list-style: none; padding: 0; }
        .sort li { padding: 6px 12px; background: #e9ecef; border-radius: 20px; cursor: pointer; }
        .sort li.active { background: #007bff; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <img class="logo" src="../../img/Home/Header/logo.svg" alt="logo" />
            <div class="menu">
                <div class="section">
    <a href="../../Favorites/index.php">
        <img src="../../img/Home/Header/love.svg" alt="Избранное" />
        <p>Избранное</p>
    </a>
</div>
                <div class="section"><a href="../Home/index.html"><img src="../../img/Home/Header/home.svg" alt="home" /><p>Главная</p></a></div>
                <div class="section"><a href="../Search/index.php"><img src="../../img/Home/Header/kino.svg" alt="kino" /><p>Кино</p></a></div>
                <div class="section"><a href="../History/index.html"><img src="../../img/Home/Header/love.svg" alt="kino" /><p>История</p></a></div>
                <div class="section">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="../Account/index.html">
                            <img src="../../img/Home/Header/subscriptions.svg" alt="account" />
                            <p>Личный кабинет</p>
                        </a>
                    <?php else: ?>
                        <a href="../../admin/register.php">
                            <img src="../../img/Home/Header/subscriptions.svg" alt="kino" />
                            <p>Войти</p>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="section"><a href="../SupportAndHelp/index.html"><img src="../../img/Home/Header/board.svg" alt="kino" /><p>Помощь</p></a></div>
                <div class="section"><a href="../Discounts/index.html"><img src="../../img/Home/Header/board.svg" alt="kino" /><p>Скидки</p></a></div>
                <div class="section"><a href="../Communities/index.html"><img src="../../img/Home/Header/board.svg" alt="kino" /><p>Сообщество</p></a></div>
                <div class="section"><a href="../AboutUs/index.html"><img src="../../img/Home/Header/board.svg" alt="kino" /><p>О компании</p></a></div>
                <div class="section"><a href="../NewsBlog/index.html"><img src="../../img/Home/Header/board.svg" alt="kino" /><p>Блог</p></a></div>
            </div>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="../../admin/logout.php"><button class="btn-header">Выйти</button></a>
            <?php else: ?>
                <a href="../Authorization/index.php"><button class="btn-header">Войти</button></a>
            <?php endif; ?>
        </header>

        <div class="search">
            <input class="search-films-input" placeholder="Введите название фильма" />
            <img class="search-films-icon" src="../../img/Home/search-films-icon.svg" alt="search" />
        </div>

        <div class="sort">
            <li class="active">мультфильм</li>
            <li>аниме</li>
            <li>ужасы</li>
            <li>фэнтези</li>
            <li>драма</li>
        </div>

        <!-- 🔐 Панель администратора (показ только если залогинен как админ: user_id = 1) -->
<!-- 🔐 Панель администратора — ТОЛЬКО для админа -->
<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <div class="admin-panel">
        <h3>🔧 Админ-панель: Добавить фильм</h3>
        <?= $message ?? '' ?>
        <form method="post" class="admin-form">
            <input type="text" name="title" placeholder="Название фильма" required />
            <input type="number" name="year" placeholder="Год (напр. 2025)" min="1800" max="2100" required />
            <input type="text" name="genres" placeholder="Жанры (через запятую)" />
            <input type="number" name="rating" placeholder="Рейтинг (0.0–10.0)" step="0.1" min="0" max="10" />
            <input type="text" name="poster_path" placeholder='Путь к постеру, например: "../../img/Global/products/Minecraft.svg"' />
            <textarea name="description" placeholder="Описание"></textarea>
            <button type="submit" name="add_movie">➕ Добавить фильм</button>
        </form>
    </div>
<?php endif; ?>

        <!-- 🔁 Динамический вывод фильмов из БД -->
        <div class="description">
            <?php if (empty($movies)): ?>
                <p>Нет фильмов. Добавьте первый через админ-панель.</p>
            <?php else: ?>
                <?php foreach ($movies as $movie): ?>
                    <div class="section">
                        <?php if (!empty($movie['poster_path'])): ?>
                            <img src="<?= htmlspecialchars($movie['poster_path']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>" />
                        <?php else: ?>
                            <div style="background:#eee; width:100%; height:200px; display:flex;align-items:center;justify-content:center">Нет постера</div>
                        <?php endif; ?>
                        <div class="wrapper-text">
                            <p><?= htmlspecialchars($movie['title']) ?> (<?= $movie['year'] ?>)</p>
                            <p>рейтинг: <span><?= number_format($movie['rating'], 1) ?></span></p>
                            <p><?= htmlspecialchars($movie['genres']) ?></p>
                            <p><?= htmlspecialchars(mb_substr($movie['description'], 0, 100)) ?><?= strlen($movie['description']) > 100 ? '...' : '' ?></p>
                            
                            <!-- Кнопка удаления (только для админа) -->
                            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] !== 'admin'): ?>
                                <a href="?delete_id=<?= $movie['id'] ?>" 
                                   class="delete-btn"
                                   onclick="return confirm('Удалить «<?= addslashes($movie['title']) ?>»?')">
                                    ❌ Удалить
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <footer>
            <hr />
            <div class="footer-wrapper">
                <a href="#top"><button><img src="../../img/Home/Footer/arrow.svg" alt="arrow" /></button></a>
                <img class="footer-logo" src="../../img/Home/Header/logo.svg" alt="logo" />
            </div>
        </footer>
    </div>

    <!-- 🔍 Простой поиск по названию (на чистом JS, без сервера) -->
    <script>
        document.querySelector('.search-films-input').addEventListener('input', function(e) {
            const query = e.target.value.toLowerCase();
            const sections = document.querySelectorAll('.description .section');
            sections.forEach(section => {
                const title = section.querySelector('p:first-of-type')?.textContent.toLowerCase() || '';
                section.style.display = title.includes(query) ? 'block' : 'none';
            });
        });

        // Сортировка жанров (просто UI-переключение)
        document.querySelectorAll('.sort li').forEach(item => {
            item.addEventListener('click', function() {
                document.querySelectorAll('.sort li').forEach(el => el.classList.remove('active'));
                this.classList.add('active');
                // Здесь можно добавить фильтрацию по жанру (оставлю как ТЗ)
            });
        });
    </script>
    <!-- 💖 Добавление в избранное (AJAX) -->
<script>
// Добавляем обработчик клика по постерам
document.addEventListener('DOMContentLoaded', function() {
    // Делегирование события — чтобы работало и для динамически добавленных фильмов
    document.querySelector('.description').addEventListener('click', async function(e) {
        // Ищем ближайший .section (карточку фильма)
        const section = e.target.closest('.section');
        if (!section) return;

        // Находим постер внутри карточки
        const img = section.querySelector('img');
        if (!img && !e.target.closest('img')) return;

        // Получаем ID фильма из ссылки удаления (если есть) или из data-атрибута
        const deleteLink = section.querySelector('.delete-btn');
        const movieId = deleteLink 
            ? new URLSearchParams(new URL(deleteLink.href).search).get('delete_id')
            : section.dataset.movieId;

        if (!movieId) {
            console.warn('Не найден movie_id для карточки');
            return;
        }

        // Проверка: авторизован ли пользователь? (по наличию индикатора)
        const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;

        if (!isLoggedIn) {
            if (confirm('Чтобы добавлять в избранное — нужно войти. Перейти на страницу входа?')) {
                window.location.href = '../Authorization/index.php';
            }
            return;
        }

        // Меняем курсор на "ожидание"
        const originalCursor = document.body.style.cursor;
        document.body.style.cursor = 'wait';
        img.style.opacity = '0.6';

        try {
            const res = await fetch('../../Favorites/toggle_favorite.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'movie_id=' + encodeURIComponent(movieId)
            });

            const data = await res.json();

            if (data.error) {
                alert('❌ ' + data.error);
                return;
            }

            // Визуальная обратная связь: добавляем/удаляем сердечко
            let favIndicator = section.querySelector('.fav-indicator');
            if (!favIndicator) {
                favIndicator = document.createElement('div');
                favIndicator.className = 'fav-indicator';
                favIndicator.style.cssText = `
                    position: absolute; top: 10px; right: 10px; 
                    font-size: 24px; cursor: pointer;
                    text-shadow: 1px 1px 2px black;
                    z-index: 10;
                `;
                section.style.position = 'relative';
                section.appendChild(favIndicator);
            }

            favIndicator.textContent = data.icon;
            favIndicator.title = data.text;

        } catch (err) {
            alert('Ошибка сети: ' + err.message);
        } finally {
            document.body.style.cursor = originalCursor;
            img.style.opacity = '1';
        }
    });

    // Инициализация: показать ❤️ для уже добавленных фильмов
    function initFavoriteIndicators() {
        const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
        if (!isLoggedIn) return;

        const sections = document.querySelectorAll('.description .section');
        sections.forEach(section => {
            const deleteLink = section.querySelector('.delete-btn');
            const movieId = deleteLink 
                ? new URLSearchParams(new URL(deleteLink.href).search).get('delete_id')
                : section.dataset.movieId;

            if (movieId) {
                fetch(`../Favorites/check_favorite.php?movie_id=${movieId}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data.is_favorite) {
                            let fav = section.querySelector('.fav-indicator');
                            if (!fav) {
                                fav = document.createElement('div');
                                fav.className = 'fav-indicator';
                                fav.style.cssText = `
                                    position: absolute; top: 10px; right: 10px; 
                                    font-size: 24px; cursor: pointer;
                                    text-shadow: 1px 1px 2px black;
                                    z-index: 10;
                                `;
                                section.style.position = 'relative';
                                section.appendChild(fav);
                            }
                            fav.textContent = '❤️';
                            fav.title = 'В избранном';
                        }
                    })
                    .catch(console.warn);
            }
        });
    }

    // Создадим check_favorite.php (ниже) → пока отложим инициализацию или сделаем без неё
    // Для простоты — опустим авто-проверку при загрузке (можно добавить позже)
});
</script>
</body>
</html>