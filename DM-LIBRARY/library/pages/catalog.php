<?php
session_start();
require_once __DIR__ . '/../helpers/db.php';
$pdo = db_connect();

$filterGenre    = (int)($_GET['genre'] ?? 0);
$filterCategory = (int)($_GET['category'] ?? 0);
$filterAuthor   = (int)($_GET['author'] ?? 0);
$search         = trim($_GET['search'] ?? '');

$perPage  = 6;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $perPage;

$where  = "WHERE 1=1";
$params = [];

if ($filterGenre > 0) { $where .= " AND b.genre_id = :genre_id"; $params[':genre_id'] = $filterGenre; }
if ($filterCategory > 0) { $where .= " AND b.category_id = :category_id"; $params[':category_id'] = $filterCategory; }
if ($filterAuthor > 0) { $where .= " AND b.author_id = :author_id"; $params[':author_id'] = $filterAuthor; }
if ($search !== '') { $where .= " AND (b.title LIKE :search OR a.last_name LIKE :search2)"; $params[':search'] = '%' . $search . '%'; $params[':search2'] = '%' . $search . '%'; }

$countSql  = "SELECT COUNT(*) AS cnt FROM books b LEFT JOIN authors a ON b.author_id = a.id_author $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total      = (int)$countStmt->fetch()['cnt'];
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) $page = $totalPages;

$sql = "SELECT b.*, a.last_name, a.first_name, a.middle_name, g.genre_name, c.category_name,
               (SELECT AVG(rating) FROM reviews r WHERE r.book_id = b.id_book) as avg_rating
        FROM books b
        LEFT JOIN authors a ON b.author_id = a.id_author
        LEFT JOIN genres g ON b.genre_id = g.id_genre
        LEFT JOIN categories c ON b.category_id = c.id_category
        $where
        ORDER BY b.id_book DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$genres     = $pdo->query('SELECT id_genre, genre_name FROM genres ORDER BY genre_name')->fetchAll();
$categories = $pdo->query('SELECT id_category, category_name FROM categories ORDER BY category_name')->fetchAll();
$authors    = $pdo->query('SELECT id_author, last_name, first_name FROM authors ORDER BY last_name')->fetchAll();

$title       = 'Библиотека — Каталог';
$page_title  = 'Каталог книг';
$breadcrumbs = ['Главная' => 'index.php', 'Каталог' => ''];

if (!empty($_SESSION['user_id'])) {
    $nav_buttons = [
        ['title' => 'Каталог',          'url' => 'catalog.php',          'active' => true],
        ['title' => 'Мои бронирования', 'url' => 'my_reservations.php',  'active' => false],
        ['title' => 'Выход',            'url' => 'logout.php',           'active' => false],
    ];
} else {
    $nav_buttons = [
        ['title' => 'Каталог',       'url' => 'catalog.php',       'active' => true],
        ['title' => 'Регистрация',   'url' => 'register.php',      'active' => false],
        ['title' => 'Вход',          'url' => 'auth.php',          'active' => false],
    ];
}

ob_start();
?>
<section class="catalog-page">

    <div class="filter-bar">
        <form method="GET" action="catalog.php" class="filter-form">
            <label for="search">Поиск:</label>
            <input type="text" name="search" id="search" value="<?= htmlspecialchars($search) ?>" placeholder="Название или автор">

            <label for="genreFilter">Жанр:</label>
            <select name="genre" id="genreFilter" onchange="this.form.submit()">
                <option value="0" <?= $filterGenre === 0 ? 'selected' : '' ?>>Все жанры</option>
                <?php foreach ($genres as $g): ?>
                    <option value="<?= (int)$g['id_genre'] ?>" <?= $filterGenre === (int)$g['id_genre'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['genre_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="categoryFilter">Категория:</label>
            <select name="category" id="categoryFilter" onchange="this.form.submit()">
                <option value="0" <?= $filterCategory === 0 ? 'selected' : '' ?>>Все категории</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id_category'] ?>" <?= $filterCategory === (int)$c['id_category'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="authorFilter">Автор:</label>
            <select name="author" id="authorFilter" onchange="this.form.submit()">
                <option value="0" <?= $filterAuthor === 0 ? 'selected' : '' ?>>Все авторы</option>
                <?php foreach ($authors as $a): ?>
                    <option value="<?= (int)$a['id_author'] ?>" <?= $filterAuthor === (int)$a['id_author'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($a['last_name'] . ' ' . $a['first_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-primary">Найти</button>
        </form>
    </div>

    <?php if (empty($books)): ?>
        <div class="empty-state"><p>Книги не найдены</p></div>
    <?php else: ?>
        <div class="books-grid">
            <?php foreach ($books as $book): ?>
                <div class="book-card">
                    <div class="book-cover-placeholder">📕</div>
                    <h3><?= htmlspecialchars($book['title']) ?></h3>
                    <p class="book-author">
                        <?= htmlspecialchars($book['last_name'] . ' ' . mb_substr($book['first_name'], 0, 1) . '.') ?>
                        <?= $book['middle_name'] ? mb_substr($book['middle_name'], 0, 1) . '.' : '' ?>
                    </p>
                    <p class="book-meta">
                        <span><?= htmlspecialchars($book['genre_name'] ?? '') ?></span>
                        <span><?= (int)$book['year_published'] ?> г.</span>
                    </p>
                    <div class="book-rating">
                        <?php
                        $avg = round($book['avg_rating'] ?? 0, 1);
                        for ($i = 1; $i <= 5; $i++):
                        ?>
                            <span class="star <?= $i <= $avg ? 'filled' : '' ?>">★</span>
                        <?php endfor; ?>
                        <span class="rating-value"><?= $avg > 0 ? $avg : '—' ?></span>
                    </div>
                    <p class="book-availability">
                        Доступно: <strong><?= (int)$book['available_copies'] ?></strong> из <?= (int)$book['total_copies'] ?>
                    </p>
                    <a href="book.php?id=<?= (int)$book['id_book'] ?>" class="btn btn-primary btn-block">Подробнее</a>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>&genre=<?= $filterGenre ?>&category=<?= $filterCategory ?>&author=<?= $filterAuthor ?>&search=<?= urlencode($search) ?>" class="page-link">&lt;</a>
                <?php else: ?>
                    <span class="page-link disabled">&lt;</span>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?= $i ?>&genre=<?= $filterGenre ?>&category=<?= $filterCategory ?>&author=<?= $filterAuthor ?>&search=<?= urlencode($search) ?>"
                       class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?>&genre=<?= $filterGenre ?>&category=<?= $filterCategory ?>&author=<?= $filterAuthor ?>&search=<?= urlencode($search) ?>" class="page-link">&gt;</a>
                <?php else: ?>
                    <span class="page-link disabled">&gt;</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';