<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] < 2) {
    header('Location: auth.php');
    exit;
}
require_once __DIR__ . '/../helpers/db.php';
$pdo = db_connect();

$successMsg = '';
$errorMsg   = '';

// ---------- Обработка POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Добавление книги
    if (isset($_POST['add_book'])) {
        $title       = trim($_POST['title'] ?? '');
        $authorId    = (int)($_POST['author_id'] ?? 0);
        $genreId     = (int)($_POST['genre_id'] ?? 0);
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $publisherId = (int)($_POST['publisher_id'] ?? 0);
        $year        = (int)($_POST['year_published'] ?? 0);
        $pages       = (int)($_POST['pages'] ?? 0);
        $copies      = (int)($_POST['total_copies'] ?? 0);
        $isbn        = trim($_POST['isbn'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($title === '' || $authorId <= 0 || $copies <= 0) {
            $errorMsg = 'Заполните обязательные поля (Название, Автор, Кол-во экземпляров)';
        } else {
            $stmt = $pdo->prepare("INSERT INTO books (title, author_id, genre_id, category_id, publisher_id, year_published, pages, isbn, description, total_copies, available_copies)
                                   VALUES (:title, :author_id, :genre_id, :category_id, :publisher_id, :year, :pages, :isbn, :description, :copies1, :copies2)");
            $stmt->execute([
                ':title' => $title, ':author_id' => $authorId, ':genre_id' => $genreId ?: null,
                ':category_id' => $categoryId ?: null, ':publisher_id' => $publisherId ?: null,
                ':year' => $year ?: null, ':pages' => $pages ?: null, ':isbn' => $isbn ?: null,
                ':description' => $description ?: null, ':copies1' => $copies, ':copies2' => $copies,
            ]);
            $successMsg = "Книга «" . htmlspecialchars($title) . "» добавлена.";
        }
    }
    // Удаление книги
    elseif (isset($_POST['delete_book'])) {
        $bookId = (int)$_POST['delete_book'];
        try {
            $pdo->prepare("DELETE FROM reviews WHERE book_id = :id")->execute([':id' => $bookId]);
            $pdo->prepare("DELETE FROM reservations WHERE book_id = :id")->execute([':id' => $bookId]);
            $pdo->prepare("DELETE FROM books WHERE id_book = :id")->execute([':id' => $bookId]);
            $successMsg = "Книга удалена.";
        } catch (PDOException $e) {
            $errorMsg = 'Ошибка: ' . $e->getMessage();
        }
    }
    // Удаление отзыва
    elseif (isset($_POST['delete_review'])) {
        $reviewId = (int)$_POST['delete_review'];
        $pdo->prepare("DELETE FROM reviews WHERE id_review = :id")->execute([':id' => $reviewId]);
        $successMsg = "Отзыв удалён.";
    }
    // Подтверждение/отмена бронирования
    elseif (isset($_POST['reservation_id']) && isset($_POST['reservation_action'])) {
        $reservationId = (int)$_POST['reservation_id'];
        $action = $_POST['reservation_action'];

        $stmt = $pdo->prepare("SELECT book_id, status FROM reservations WHERE id_reservation = :id");
        $stmt->execute([':id' => $reservationId]);
        $res = $stmt->fetch();

        if ($res) {
            if ($action === 'confirm' && $res['status'] === 'pending') {
                $pdo->beginTransaction();
                try {
                    $pdo->prepare("UPDATE reservations SET status = 'confirmed', confirmed_at = NOW(), confirmed_by = :user_id WHERE id_reservation = :id")
                        ->execute([':user_id' => $_SESSION['user_id'], ':id' => $reservationId]);
                    $pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id_book = :id AND available_copies > 0")
                        ->execute([':id' => (int)$res['book_id']]);
                    $pdo->commit();
                    $successMsg = "Бронирование подтверждено.";
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    $errorMsg = 'Ошибка: ' . $e->getMessage();
                }
            } elseif ($action === 'cancel') {
                $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id_reservation = :id")
                    ->execute([':id' => $reservationId]);
                $successMsg = "Бронирование отменено.";
            }
        }
    }
}

// ---------- Статистика (компактно) ----------
$totalBooks       = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM books")->fetch()['cnt'];
$totalReviews     = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM reviews")->fetch()['cnt'];
$pendingRes       = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM reservations WHERE status = 'pending'")->fetch()['cnt'];
$activeRes        = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM reservations WHERE status = 'confirmed'")->fetch()['cnt'];

// ---------- Отзывы (главная секция) ----------
$reviews = $pdo->query("SELECT rv.*, b.title AS book_title, u.fio AS user_fio, u.login AS user_login
                       FROM reviews rv
                       JOIN books b ON rv.book_id = b.id_book
                       JOIN users u ON rv.user_id = u.id_user
                       ORDER BY rv.created_at DESC")->fetchAll();

// ---------- Активные бронирования (pending + confirmed) ----------
$activeReservations = $pdo->query("SELECT r.*, b.title, u.fio AS user_fio
                                   FROM reservations r
                                   JOIN books b ON r.book_id = b.id_book
                                   JOIN users u ON r.user_id = u.id_user
                                   WHERE r.status IN ('pending','confirmed')
                                   ORDER BY r.reservation_date DESC")->fetchAll();

// ---------- Список книг (для удаления) ----------
$books = $pdo->query("SELECT b.*, a.last_name, a.first_name
                      FROM books b
                      LEFT JOIN authors a ON b.author_id = a.id_author
                      ORDER BY b.id_book DESC")->fetchAll();

// ---------- Данные для формы добавления ----------
$genres     = $pdo->query('SELECT * FROM genres ORDER BY genre_name')->fetchAll();
$categories = $pdo->query('SELECT * FROM categories ORDER BY category_name')->fetchAll();
$authors    = $pdo->query('SELECT * FROM authors ORDER BY last_name')->fetchAll();
$publishers = $pdo->query('SELECT * FROM publishers ORDER BY publisher_name')->fetchAll();

$title       = 'Библиотека — Админ-панель';
$page_title  = 'Панель администратора';
$breadcrumbs = ['Главная' => 'index.php', 'Админ-панель' => ''];
$nav_buttons = [
    ['title' => 'Главная', 'url' => 'index.php',  'active' => false],
    ['title' => 'Выход',   'url' => 'logout.php', 'active' => false],
];

ob_start();
?>
<section class="admin-page">

    <?php if ($successMsg): ?><div class="success-message">✅ <?= $successMsg ?></div><?php endif; ?>
    <?php if ($errorMsg): ?><div class="error-message">❌ <?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

    <!-- Компактная статистика -->
    <div class="admin-info">
        <p>Администратор: <strong><?= htmlspecialchars($_SESSION['user_fio']) ?></strong>
           (<?= htmlspecialchars($_SESSION['role_name']) ?>)</p>
        <div class="stats-grid">
            <div class="stat-card"><span class="stat-num"><?= $totalBooks ?></span><span class="stat-label">📚 Книг</span></div>
            <div class="stat-card"><span class="stat-num"><?= $totalReviews ?></span><span class="stat-label">⭐ Отзывов</span></div>
            <div class="stat-card"><span class="stat-num"><?= $pendingRes ?></span><span class="stat-label">⏳ Ожидают</span></div>
            <div class="stat-card"><span class="stat-num"><?= $activeRes ?></span><span class="stat-label">📖 Выдано</span></div>
        </div>
    </div>

    <!-- ГЛАВНОЕ: Отзывы -->
    <div class="admin-section">
        <h3>⭐ Отзывы читателей (<?= $totalReviews ?>)</h3>
        <?php if (empty($reviews)): ?>
            <p class="text-muted">Отзывов пока нет</p>
        <?php else: ?>
            <div class="admin-table-wrapper">
                <table class="admin-table reviews-table">
                    <thead>
                        <tr>
                            <th>Дата</th>
                            <th>Читатель</th>
                            <th>Книга</th>
                            <th>Оценка</th>
                            <th>Комментарий</th>
                            <th>Действие</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $rev): ?>
                            <tr>
                                <td><?= date('d.m.Y H:i', strtotime($rev['created_at'])) ?></td>
                                <td>
                                    <?= htmlspecialchars($rev['user_fio']) ?><br>
                                    <small class="text-muted"><?= htmlspecialchars($rev['user_login']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($rev['book_title']) ?></td>
                                <td>
                                    <div class="review-stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <span class="star <?= $i <= (int)$rev['rating'] ? 'filled' : '' ?>">★</span>
                                        <?php endfor; ?>
                                    </div>
                                </td>
                                <td class="review-comment"><?= nl2br(htmlspecialchars($rev['comment'])) ?></td>
                                <td>
                                    <form method="POST" action="admin.php" style="display:inline"
                                          onsubmit="return confirm('Удалить отзыв?');">
                                        <input type="hidden" name="delete_review" value="<?= (int)$rev['id_review'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">🗑</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Активные бронирования -->
    <div class="admin-section">
        <h3>📋 Бронирования (<?= count($activeReservations) ?>)</h3>
        <?php if (empty($activeReservations)): ?>
            <p class="text-muted">Нет активных бронирований</p>
        <?php else: ?>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr><th>Книга</th><th>Читатель</th><th>Вернуть до</th><th>Статус</th><th>Действие</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activeReservations as $res): ?>
                            <tr>
                                <td><?= htmlspecialchars($res['title']) ?></td>
                                <td><?= htmlspecialchars($res['user_fio']) ?></td>
                                <td><?= date('d.m.Y', strtotime($res['return_date'])) ?></td>
                                <td><span class="status-badge reservation-status-<?= $res['status'] ?>"><?= htmlspecialchars($res['status']) ?></span></td>
                                <td>
                                    <?php if ($res['status'] === 'pending'): ?>
                                        <form method="POST" action="admin.php" class="status-form">
                                            <input type="hidden" name="reservation_id" value="<?= (int)$res['id_reservation'] ?>">
                                            <button type="submit" name="reservation_action" value="confirm" class="btn btn-sm btn-success">✓ Подтвердить</button>
                                            <button type="submit" name="reservation_action" value="cancel" class="btn btn-sm btn-danger">✗ Отменить</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="admin.php" style="display:inline">
                                            <input type="hidden" name="reservation_id" value="<?= (int)$res['id_reservation'] ?>">
                                            <button type="submit" name="reservation_action" value="cancel" class="btn btn-sm btn-danger">✗ Отменить</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Добавить книгу -->
    <div class="admin-section">
        <h3>📚 Добавить книгу</h3>
        <form method="POST" action="admin.php" class="auth-form admin-form">
            <div class="form-row">
                <div class="form-group">
                    <label>Название *</label>
                    <input type="text" name="title" required>
                </div>
                <div class="form-group">
                    <label>Автор *</label>
                    <select name="author_id" required>
                        <option value="">-- Выберите --</option>
                        <?php foreach ($authors as $a): ?>
                            <option value="<?= (int)$a['id_author'] ?>"><?= htmlspecialchars($a['last_name'] . ' ' . $a['first_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Жанр</label>
                    <select name="genre_id">
                        <option value="0">-- Не выбран --</option>
                        <?php foreach ($genres as $g): ?>
                            <option value="<?= (int)$g['id_genre'] ?>"><?= htmlspecialchars($g['genre_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Категория</label>
                    <select name="category_id">
                        <option value="0">-- Не выбрана --</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id_category'] ?>"><?= htmlspecialchars($c['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Издательство</label>
                    <select name="publisher_id">
                        <option value="0">-- Не выбрано --</option>
                        <?php foreach ($publishers as $p): ?>
                            <option value="<?= (int)$p['id_publisher'] ?>"><?= htmlspecialchars($p['publisher_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Год</label>
                    <input type="number" name="year_published" min="1000" max="2100">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Страниц</label><input type="number" name="pages" min="1"></div>
                <div class="form-group"><label>ISBN</label><input type="text" name="isbn"></div>
                <div class="form-group"><label>Кол-во экземпляров *</label><input type="number" name="total_copies" min="1" required></div>
            </div>
            <div class="form-group">
                <label>Описание</label>
                <textarea name="description" rows="3"></textarea>
            </div>
            <button type="submit" name="add_book" class="btn btn-primary">Добавить книгу</button>
        </form>
    </div>

    <!-- Список книг (скроен по умолчанию) -->
    <div class="admin-section">
        <h3>
            📖 Все книги (<?= $totalBooks ?>)
            <button type="button" class="btn btn-sm toggle-btn" onclick="toggleBooks()">Показать / скрыть</button>
        </h3>
        <div id="booksList" style="display:none;">
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr><th>ID</th><th>Название</th><th>Автор</th><th>Доступно</th><th>Действия</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td><?= (int)$book['id_book'] ?></td>
                                <td><a href="book.php?id=<?= (int)$book['id_book'] ?>" target="_blank"><?= htmlspecialchars($book['title']) ?></a></td>
                                <td><?= htmlspecialchars($book['last_name'] . ' ' . $book['first_name']) ?></td>
                                <td><strong><?= (int)$book['available_copies'] ?></strong> / <?= (int)$book['total_copies'] ?></td>
                                <td>
                                    <form method="POST" action="admin.php" style="display:inline" onsubmit="return confirm('Удалить книгу?');">
                                        <input type="hidden" name="delete_book" value="<?= (int)$book['id_book'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">🗑</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</section>

<script>
function toggleBooks() {
    var el = document.getElementById('booksList');
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'block' : 'none';
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';