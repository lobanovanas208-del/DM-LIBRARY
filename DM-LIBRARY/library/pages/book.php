<?php
session_start();
require_once __DIR__ . '/../helpers/db.php';
$pdo = db_connect();

$bookId = (int)($_GET['id'] ?? 0);
if ($bookId <= 0) { header('Location: catalog.php'); exit; }

$stmt = $pdo->prepare("SELECT b.*, a.last_name, a.first_name, a.middle_name, a.birth_year, a.country,
                              g.genre_name, c.category_name, p.publisher_name
                       FROM books b
                       LEFT JOIN authors a ON b.author_id = a.id_author
                       LEFT JOIN genres g ON b.genre_id = g.id_genre
                       LEFT JOIN categories c ON b.category_id = c.id_category
                       LEFT JOIN publishers p ON b.publisher_id = p.id_publisher
                       WHERE b.id_book = :id");
$stmt->execute([':id' => $bookId]);
$book = $stmt->fetch();

if (!$book) { header('Location: catalog.php'); exit; }

// Отзывы
$stmt = $pdo->prepare("SELECT r.*, u.fio, u.login FROM reviews r LEFT JOIN users u ON r.user_id = u.id_user WHERE r.book_id = :id ORDER BY r.created_at DESC");
$stmt->execute([':id' => $bookId]);
$reviews = $stmt->fetchAll();

// Бронирование
$reserveSuccess = false;
$reserveError   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reserve_book'])) {
    if (!isset($_SESSION['user_id'])) {
        $reserveError = 'Войдите в систему';
    } elseif ((int)$book['available_copies'] <= 0) {
        $reserveError = 'Книга недоступна для бронирования';
    } else {
        $returnDate = trim($_POST['return_date'] ?? '');
        if ($returnDate === '' || strtotime($returnDate) <= time()) {
            $reserveError = 'Укажите корректную дату возврата (будущую)';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO reservations (book_id, user_id, reservation_date, return_date, status)
                                       VALUES (:book_id, :user_id, CURDATE(), :return_date, 'pending')");
                $stmt->execute([
                    ':book_id' => $bookId,
                    ':user_id' => $_SESSION['user_id'],
                    ':return_date' => $returnDate,
                ]);
                $reserveSuccess = true;
            } catch (PDOException $e) {
                $reserveError = 'Ошибка: ' . $e->getMessage();
            }
        }
    }
}

// Отзыв (только после completed бронирования)
$reviewSuccess = false;
$reviewError   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $reviewError = 'Войдите в систему';
    } else {
        $stars   = (int)($_POST['stars'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        $reservationId = (int)($_POST['reservation_id'] ?? 0);

        $stmt = $pdo->prepare("SELECT id_reservation FROM reservations WHERE id_reservation = :id AND user_id = :user_id AND status = 'completed'");
        $stmt->execute([':id' => $reservationId, ':user_id' => $_SESSION['user_id']]);
        $res = $stmt->fetch();

        if (!$res) {
            $reviewError = 'Отзыв можно оставить только после завершения бронирования';
        } elseif ($stars < 1 || $stars > 5) {
            $reviewError = 'Оценка от 1 до 5';
        } elseif ($comment === '') {
            $reviewError = 'Введите комментарий';
        } else {
            $stmt = $pdo->prepare("SELECT id_review FROM reviews WHERE reservation_id = :id");
            $stmt->execute([':id' => $reservationId]);
            if ($stmt->fetch()) {
                $reviewError = 'Вы уже оставили отзыв';
            } else {
                $stmt = $pdo->prepare("INSERT INTO reviews (book_id, user_id, reservation_id, rating, comment) VALUES (:book_id, :user_id, :reservation_id, :rating, :comment)");
                $stmt->execute([
                    ':book_id' => $bookId,
                    ':user_id' => $_SESSION['user_id'],
                    ':reservation_id' => $reservationId,
                    ':rating' => $stars,
                    ':comment' => $comment,
                ]);
                $reviewSuccess = true;
            }
        }
    }
}

// Мои completed бронирования этой книги
$myCompletedReservations = [];
if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id_reservation FROM reservations WHERE book_id = :book_id AND user_id = :user_id AND status = 'completed'");
    $stmt->execute([':book_id' => $bookId, ':user_id' => $_SESSION['user_id']]);
    $myCompletedReservations = $stmt->fetchAll();
}

$title       = 'Библиотека — ' . $book['title'];
$page_title  = $book['title'];
$breadcrumbs = ['Главная' => 'index.php', 'Каталог' => 'catalog.php', $book['title'] => ''];

if (!empty($_SESSION['user_id'])) {
    $nav_buttons = [
        ['title' => 'Каталог',          'url' => 'catalog.php',          'active' => false],
        ['title' => 'Мои бронирования', 'url' => 'my_reservations.php',  'active' => false],
        ['title' => 'Выход',            'url' => 'logout.php',           'active' => false],
    ];
} else {
    $nav_buttons = [
        ['title' => 'Каталог',       'url' => 'catalog.php',       'active' => false],
        ['title' => 'Регистрация',   'url' => 'register.php',      'active' => false],
        ['title' => 'Вход',          'url' => 'auth.php',          'active' => false],
    ];
}

ob_start();
?>
<section class="book-detail-page">
    <div class="book-detail">
        <div class="book-detail-cover">
            <div class="book-cover-placeholder large">📕</div>
        </div>
        <div class="book-detail-info">
            <h2><?= htmlspecialchars($book['title']) ?></h2>
            <p class="book-author-large">
                <?= htmlspecialchars($book['last_name'] . ' ' . $book['first_name'] . ' ' . ($book['middle_name'] ?? '')) ?>
            </p>
            <div class="book-meta-grid">
                <div class="meta-item"><span class="label">Жанр:</span><span class="value"><?= htmlspecialchars($book['genre_name'] ?? '—') ?></span></div>
                <div class="meta-item"><span class="label">Категория:</span><span class="value"><?= htmlspecialchars($book['category_name'] ?? '—') ?></span></div>
                <div class="meta-item"><span class="label">Издательство:</span><span class="value"><?= htmlspecialchars($book['publisher_name'] ?? '—') ?></span></div>
                <div class="meta-item"><span class="label">Год:</span><span class="value"><?= (int)$book['year_published'] ?></span></div>
                <div class="meta-item"><span class="label">Страниц:</span><span class="value"><?= (int)$book['pages'] ?></span></div>
                <div class="meta-item"><span class="label">ISBN:</span><span class="value"><?= htmlspecialchars($book['isbn'] ?? '—') ?></span></div>
                <div class="meta-item"><span class="label">Язык:</span><span class="value"><?= htmlspecialchars($book['language'] ?? 'Русский') ?></span></div>
                <div class="meta-item"><span class="label">Доступно:</span><span class="value"><strong><?= (int)$book['available_copies'] ?></strong> из <?= (int)$book['total_copies'] ?></span></div>
            </div>
            <?php if ($book['description']): ?>
                <div class="book-description">
                    <h3>Описание</h3>
                    <p><?= nl2br(htmlspecialchars($book['description'])) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($reserveSuccess): ?>
                <div class="success-message">✅ Заявка на бронирование отправлена! Ожидайте подтверждения библиотекаря.</div>
            <?php endif; ?>
            <?php if ($reserveError): ?>
                <div class="error-message">❌ <?= htmlspecialchars($reserveError) ?></div>
            <?php endif; ?>

            <?php if (!empty($_SESSION['user_id']) && $_SESSION['role_id'] == 1 && (int)$book['available_copies'] > 0): ?>
                <form method="POST" action="book.php?id=<?= $bookId ?>" class="reserve-book-form">
                    <div class="form-group">
                        <label for="return_date">Дата возврата:</label>
                        <input type="date" id="return_date" name="return_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                    </div>
                    <button type="submit" name="reserve_book" class="btn btn-primary btn-block">📖 Забронировать книгу</button>
                </form>
            <?php elseif ((int)$book['available_copies'] <= 0): ?>
                <div class="unavailable-message">❌ Книга недоступна для бронирования</div>
            <?php elseif (empty($_SESSION['user_id'])): ?>
                <p class="text-muted">Войдите в систему, чтобы забронировать книгу</p>
            <?php endif; ?>
        </div>
    </div>

    <section class="reviews-section">
        <h3>Отзывы читателей (<?= count($reviews) ?>)</h3>

        <?php if ($reviewSuccess): ?>
            <div class="success-message">✅ Отзыв сохранён!</div>
        <?php endif; ?>
        <?php if ($reviewError): ?>
            <div class="error-message">❌ <?= htmlspecialchars($reviewError) ?></div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['user_id']) && !empty($myCompletedReservations)): ?>
            <?php
            $canReview = false;
            $firstAvailableReservation = null;
            foreach ($myCompletedReservations as $cr) {
                $stmt = $pdo->prepare("SELECT id_review FROM reviews WHERE reservation_id = :id");
                $stmt->execute([':id' => (int)$cr['id_reservation']]);
                if (!$stmt->fetch()) { $canReview = true; $firstAvailableReservation = (int)$cr['id_reservation']; break; }
            }
            ?>
            <?php if ($canReview): ?>
                <div class="review-form-wrapper">
                    <h4>Оставить отзыв</h4>
                    <form method="POST" action="book.php?id=<?= $bookId ?>" class="auth-form">
                        <input type="hidden" name="reservation_id" value="<?= $firstAvailableReservation ?>">
                        <div class="form-group">
                            <label>Оценка (1-5):</label>
                            <input type="number" name="stars" min="1" max="5" value="5" required>
                        </div>
                        <div class="form-group">
                            <label>Комментарий:</label>
                            <textarea name="comment" rows="3" placeholder="Ваш отзыв..." required></textarea>
                        </div>
                        <button type="submit" name="submit_review" class="btn btn-primary">Отправить отзыв</button>
                    </form>
                </div>
            <?php else: ?>
                <p class="text-muted">Вы уже оставили отзыв к этой книге</p>
            <?php endif; ?>
        <?php elseif (!empty($_SESSION['user_id'])): ?>
            <p class="text-muted">Отзыв можно оставить после завершения бронирования</p>
        <?php else: ?>
            <p class="text-muted">Войдите, чтобы оставить отзыв</p>
        <?php endif; ?>

        <div class="reviews-list">
            <?php if (empty($reviews)): ?>
                <p class="text-muted">Отзывов пока нет</p>
            <?php else: ?>
                <?php foreach ($reviews as $rev): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <strong><?= htmlspecialchars($rev['fio'] ?? $rev['login']) ?></strong>
                            <div class="review-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="star <?= $i <= (int)$rev['rating'] ? 'filled' : '' ?>">★</span>
                                <?php endfor; ?>
                            </div>
                            <small class="text-muted"><?= date('d.m.Y', strtotime($rev['created_at'])) ?></small>
                        </div>
                        <p><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';