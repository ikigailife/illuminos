<?php
session_start();

// === Подключение к БД ===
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

// === Получаем активный жанр из URL (или 'все') ===
$active_genre = $_GET['genre'] ?? 'мультфильм'; // по умолчанию — первый в списке
// Допустимые жанры (для безопасности)
$allowed_genres = ['все', 'мультфильм', 'аниме', 'ужасы', 'фэнтези', 'драма'];
if (!in_array($active_genre, $allowed_genres)) {
    $active_genre = 'все';
}

// === Готовим SQL-запрос с фильтрацией ===
if ($active_genre === 'все') {
    $stmt = $pdo->query("SELECT * FROM movies ORDER BY year DESC, title ASC");
} else {
    // Ищем жанр как отдельное слово (чтобы 'аниме' не находило 'киноаниме')
    $search_genre = "%{$active_genre}%";
    $stmt = $pdo->prepare("
        SELECT * FROM movies 
        WHERE LOWER(genres) LIKE ? 
        ORDER BY year DESC, title ASC
    ");
    $stmt->execute([$search_genre]);
}
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === Обработка добавления фильма (с ЗАГРУЗКОЙ ФОТО) ===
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
        $poster_path = null;

        // === Обработка загрузки постера ===
        if (!empty($_FILES['poster']['name'])) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5 МБ

            if ($_FILES['poster']['error'] !== UPLOAD_ERR_OK) {
                $message = '<p style="color:red">Ошибка загрузки файла.</p>';
            } elseif (!in_array($_FILES['poster']['type'], $allowed_types)) {
                $message = '<p style="color:red">Разрешены только JPG, PNG, GIF, WebP.</p>';
            } elseif ($_FILES['poster']['size'] > $max_size) {
                $message = '<p style="color:red">Файл слишком большой (макс. 5 МБ).</p>';
            } else {
                // Генерируем безопасное имя
                $ext = pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION);
                $filename = 'poster_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . strtolower($ext);
                $upload_dir = __DIR__ . '/../uploads/';
                $upload_path = $upload_dir . $filename;

                // Создаём папку uploads, если не существует
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                if (move_uploaded_file($_FILES['poster']['tmp_name'], $upload_path)) {
                    $poster_path = 'uploads/' . $filename; // путь от корня сайта
                } else {
                    $message = '<p style="color:red">Не удалось сохранить файл на сервер.</p>';
                }
            }
        }

        // === Валидация и вставка в БД ===
        if (empty($message)) {
            if (empty($title) || $year < 1800 || $year > 2100) {
                $message = '<p style="color:red">Название и корректный год обязательны.</p>';
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO movies (title, year, genres, rating, description, poster_path) 
                                           VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $year, $genres, $rating, $description, $poster_path]);
                    
// ✅ УСПЕХ: редиректим на ВСЕ фильмы, чтобы новый точно отобразился
$redirect = $_SERVER['PHP_SELF'] . '?genre=все';
header('Location: ' . $redirect);
exit;
                    
                } catch (Exception $e) {
                    $message = '<p style="color:red">Ошибка БД: ' . htmlspecialchars($e->getMessage()) . '</p>';
                }
            }
        }
    }
}

// === Обработка удаления фильма ===
if (isset($_GET['delete_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    $id = (int)$_GET['delete_id'];

    // Удаляем файл с сервера, если есть
    $stmt = $pdo->prepare("SELECT poster_path FROM movies WHERE id = ?");
    $stmt->execute([$id]);
    $movie = $stmt->fetch();
    if ($movie && $movie['poster_path'] && file_exists(__DIR__ . '/../' . $movie['poster_path'])) {
        unlink(__DIR__ . '/../' . $movie['poster_path']);
    }

    // Удаляем из БД
    $pdo->prepare("DELETE FROM movies WHERE id = ?")->execute([$id]);
    
    // Сохраняем активный жанр после удаления
$redirect = $_SERVER['PHP_SELF'] . '?genre=все';
    header('Location: ' . $redirect);
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="../css/style.css" />
    <link rel="stylesheet" href="../css/Search.css" />
    <title>Поиск фильмов</title>
    <style>
        /* Доп. стили для формы и уведомлений */
        .admin-panel { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .admin-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-top: 10px; }
        .admin-form input, .admin-form textarea, .admin-form button, .admin-form .file-input {
            padding: 8px; border: 1px solid #ccc; border-radius: 4px;
        }
        .movie-card .delete-btn {
            color: #dc3545; text-decoration: underline; font-size: 0.9em;
            background: none; border: none; cursor: pointer;
            margin-top: 5px; padding: 0;
        }
        .notification { margin: 10px 0; }
        .sort { display: flex; flex-wrap: wrap; gap: 10px; list-style: none; padding: 0; margin: 20px 0; }
        .sort li { 
            padding: 6px 12px; 
            background: #e9ecef; 
            border-radius: 20px; 
            cursor: pointer;
            transition: all 0.2s;
        }
        .sort li:hover { background: #dfe5eb; }
        .sort li.active { 
            background: #007bff; 
            color: white; 
        }

        /* Стиль для кнопки загрузки */
        .file-input-wrapper {
            display: flex; flex-direction: column;
        }
        .file-input-wrapper label {
            margin-bottom: 4px; font-weight: bold; font-size: 0.9em;
        }
        input[type="file"] {
            border: none;
            padding: 4px 8px;
        }
        .file-hint {
            font-size: 0.8em; color: #666;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <img class="logo" src="../img/Home/Header/logo.svg" alt="logo" />
            <div class="menu">
                <div class="section"><a href="../Home/index.html"><img src="../img/Home/Header/home.svg" alt="home" /><p>Главная</p></a></div>
                <div class="section"><a href="../page/Search/index.php"><img src="../img/Home/Header/kino.svg" alt="kino" /><p>Кино</p></a></div>
                <div class="section"><a href="../History/index.html"><img src="../img/Home/Header/love.svg" alt="kino" /><p>История</p></a></div>
                <div class="section">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="../Account/index.php">
                            <img src="../img/Home/Header/subscriptions.svg" alt="account" />
                            <p>Личный кабинет</p>
                        </a>
                    <?php else: ?>
                        <a href="../Authorization/index.php">
                            <img src="../img/Home/Header/subscriptions.svg" alt="kino" />
                            <p>Войти</p>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="section"><a href="../SupportAndHelp/index.html"><img src="../img/Home/Header/board.svg" alt="kino" /><p>Помощь</p></a></div>
                <div class="section"><a href="../Discounts/index.html"><img src="../img/Home/Header/board.svg" alt="kino" /><p>Скидки</p></a></div>
                <div class="section"><a href="../Communities/index.html"><img src="../img/Home/Header/board.svg" alt="kino" /><p>Сообщество</p></a></div>
                <div class="section"><a href="../AboutUs/index.html"><img src="../img/Home/Header/board.svg" alt="kino" /><p>О компании</p></a></div>
                <div class="section"><a href="../NewsBlog/index.html"><img src="../img/Home/Header/board.svg" alt="kino" /><p>Блог</p></a></div>
            </div>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="../Auth/logout.php"><button class="btn-header">Выйти</button></a>
            <?php else: ?>
                <a href="../Authorization/index.php"><button class="btn-header">Войти</button></a>
            <?php endif; ?>
        </header>

        <div class="search">
            <input class="search-films-input" placeholder="Введите название фильма" />
            <img class="search-films-icon" src="../img/Home/search-films-icon.svg" alt="search" />
        </div>

        <!-- 🔁 Фильтр по жанрам -->
        <div class="sort">
            <li data-genre="все" <?= $active_genre === 'все' ? 'class="active"' : '' ?>>все</li>
            <li data-genre="мультфильм" <?= $active_genre === 'мультфильм' ? 'class="active"' : '' ?>>мультфильм</li>
            <li data-genre="аниме" <?= $active_genre === 'аниме' ? 'class="active"' : '' ?>>аниме</li>
            <li data-genre="ужасы" <?= $active_genre === 'ужасы' ? 'class="active"' : '' ?>>ужасы</li>
            <li data-genre="фэнтези" <?= $active_genre === 'фэнтези' ? 'class="active"' : '' ?>>фэнтези</li>
            <li data-genre="драма" <?= $active_genre === 'драма' ? 'class="active"' : '' ?>>драма</li>
        </div>

        <!-- 🔐 Админ-панель -->
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <div class="admin-panel">
                <h3>🔧 Админ-панель: Добавить фильм</h3>
                <?= $message ?? '' ?>
                <form method="post" class="admin-form" enctype="multipart/form-data">
                    <input type="text" name="title" placeholder="Название фильма" required />
                    <input type="number" name="year" placeholder="Год (напр. 2025)" min="1800" max="2100" required />
                    <input type="text" name="genres" placeholder="Жанры (через запятую)" />
                    <input type="number" name="rating" placeholder="Рейтинг (0.0–10.0)" step="0.1" min="0" max="10" />
                    
                    <div class="file-input-wrapper">
                        <label for="poster">Постер фильма</label>
                        <input type="file" id="poster" name="poster" accept="image/*">
                        <small class="file-hint">JPG, PNG, GIF, WebP • до 5 МБ</small>
                    </div>
                    
                    <textarea name="description" placeholder="Описание"></textarea>
                    <button type="submit" name="add_movie">➕ Добавить фильм</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- 🔁 Вывод фильмов -->
        <div class="description">
            <?php if (empty($movies)): ?>
                <p>Нет фильмов. Добавьте первый через админ-панель.</p>
            <?php else: ?>
                <?php foreach ($movies as $movie): ?>
                    <div class="section" data-genres="<?= htmlspecialchars(strtolower($movie['genres'])) ?>">
                        <?php if (!empty($movie['poster_path'])): ?>
                            <img src="../<?= htmlspecialchars($movie['poster_path']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>" />
                        <?php else: ?>
                            <div style="background:#eee; width:100%; height:200px; display:flex;align-items:center;justify-content:center">Нет постера</div>
                        <?php endif; ?>
                        <div class="wrapper-text">
                            <p><?= htmlspecialchars($movie['title']) ?> (<?= $movie['year'] ?>)</p>
                            <p>рейтинг: <span><?= number_format($movie['rating'], 1) ?></span></p>
                            <p><?= htmlspecialchars($movie['genres']) ?></p>
                            <p><?= htmlspecialchars(mb_substr($movie['description'], 0, 100)) ?><?= strlen($movie['description']) > 100 ? '...' : '' ?></p>
                            
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                <a href="?delete_id=<?= $movie['id'] ?>&genre=<?= urlencode($active_genre) ?>" 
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
                <a href="#top"><button><img src="../img/Home/Footer/arrow.svg" alt="arrow" /></button></a>
                <img class="footer-logo" src="../img/Home/Header/logo.svg" alt="logo" />
            </div>
        </footer>
    </div>

    <!-- 🔍 Поиск + Фильтрация по жанрам -->
    <script>
        // Кэшируем элементы
        const searchInput = document.querySelector('.search-films-input');
        const genreItems = document.querySelectorAll('.sort li');
        const movieSections = document.querySelectorAll('.description .section');

        // Функция фильтрации
        function filterMovies() {
            const query = searchInput.value.toLowerCase().trim();
            const activeGenre = document.querySelector('.sort li.active')?.dataset.genre || 'все';

            movieSections.forEach(section => {
                const title = section.querySelector('p:first-of-type')?.textContent.toLowerCase() || '';
                const genres = section.dataset.genres || '';

                const matchesSearch = query === '' || title.includes(query);
                const matchesGenre = 
                    activeGenre === 'все' || 
                    genres.split(',').some(g => g.trim() === activeGenre);

                section.style.display = (matchesSearch && matchesGenre) ? 'block' : 'none';
            });
        }

        // Обработчики
        searchInput.addEventListener('input', filterMovies);

        genreItems.forEach(item => {
            item.addEventListener('click', function() {
                // Снимаем активный класс
                genreItems.forEach(el => el.classList.remove('active'));
                // Добавляем активный
                this.classList.add('active');
                // Обновляем URL без перезагрузки (опционально)
                const genre = this.dataset.genre;
                history.pushState(null, '', genre === 'все' ? 'index.php' : `?genre=${encodeURIComponent(genre)}`);
                // Фильтруем
                filterMovies();
            });
        });

        // Инициализация (на случай, если жанр задан в URL)
        filterMovies();
    </script>
</body>
</html>