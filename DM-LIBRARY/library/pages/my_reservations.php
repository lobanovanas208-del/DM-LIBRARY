<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }
require_once __DIR__ . '/../helpers/db.php';
$pdo = db_connect();

// Возврат книги
$returnSuccess = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_book'])) {
    $reservationId = (int)$_POST['reservation_id'];
    try {
        $stmt = $pdo->prepare("SELECT book_id, status FROM reservations WHERE id_reservation = :id AND user_id = :user_id");
        $stmt->execute([':id' => $reservationId, ':user_id' => $_SESSION['user_id']]);
        $res = $stmt->fetch();

        if ($res && $res['status'] === 'confirmed') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE reservations SET status = 'completed', actual_return_date = CURDATE() WHERE id_reservation = :id");
            $stmt->execute([':id' => $reservationId]);

            $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id_book = :id");
            $stmt->execute([':id' => (int)$res['book_id']]);

            $pdo->commit();
            $returnSuccess = true;
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
    }
}

// Оставить отзыв
$reviewSuccess = false;
$reviewError   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $reservationId = (int)($_POST['reservation_id'] ?? 0);
    $stars   = (int)($_POST['stars'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    // Проверяем, что бронирование completed и принадлежит пользователю
    $stmt = $pdo->prepare("SELECT id_reservation, book_id FROM reservations WHERE id_reservation = :id AND user_id = :user_id AND status = 'completed'");
    $stmt->execute([':id' => $reservationId, ':user_id' => $_SESSION['user_id']]);
    $res = $stmt->fetch();

    if (!$res) {
        $reviewError = 'Отзыв можно оставить только для завершённых бронирований';
    } elseif ($stars < 1 || $stars > 5) {
        $reviewError = 'Оценка должна быть от 1 до 5';
    } elseif ($comment === '') {
        $reviewError = 'Введите комментарий';
    } else {
        // Проверяем, не оставлял ли уже отзыв
        $stmt = $pdo->prepare("SELECT id_review FROM reviews WHERE reservation_id = :id");
        $stmt->execute([':id' => $reservationId]);
        if ($stmt->fetch()) {
            $reviewError = 'Вы уже оставили отзыв к этому бронированию';
        } else {
            $stmt = $pdo->prepare("INSERT INTO reviews (book_id, user_id, reservation_id, rating, comment) VALUES (:book_id, :user_id, :reservation_id, :rating, :comment)");
            $stmt->execute([
                ':book_id'        => (int)$res['book_id'],
                ':user_id'        => $_SESSION['user_id'],
                ':reservation_id' => $reservationId,
                ':rating'         => $stars,
                ':comment'        => $comment,
            ]);
            $reviewSuccess = true;
        }
    }
}

// Мои бронирования
$stmt = $pdo->prepare("SELECT r.*, b.title, a.last_name, a.first_name
                       FROM reservations r
                       JOIN books b ON r.book_id = b.id_book
                       LEFT JOIN authors a ON b.author_id = a.id_author
                       WHERE r.user_id = :user_id
                       ORDER BY r.reservation_date DESC");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$reservations = $stmt->fetchAll();

// Мои отзывы
$stmt = $pdo->prepare("SELECT rv.*, b.title FROM reviews rv JOIN books b ON rv.book_id = b.id_book WHERE rv.user_id = :user_id ORDER BY rv.created_at DESC");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$myReviews = $stmt->fetchAll();

// Для каждого completed бронирования проверяем, есть ли уже отзыв
$canReviewMap = [];
foreach ($reservations as $res) {
    if ($res['status'] === 'completed') {
        $stmt = $pdo->prepare("SELECT id_review FROM reviews WHERE reservation_id = :id");
        $stmt->execute([':id' => (int)$res['id_reservation']]);
        $canReviewMap[(int)$res['id_reservation']] = !$stmt->fetch();
    }
}

$title       = 'Библиотека — Мои бронирования';
$page_title  = 'Мои бронирования';
$breadcrumbs = ['Главная' => 'index.php', 'Мои бронирования' => ''];
$nav_buttons = [
    ['title' => 'Каталог',          'url' => 'catalog.php',          'active' => false],
    ['title' => 'Мои бронирования', 'url' => 'my_reservations.php',  'active' => true],
    ['title' => 'Выход',            'url' => 'logout.php',           'active' => false],
];

ob_start();
?>
<section class="my-books-page">

    <?php if ($returnSuccess): ?>
        <div class="success-message">✅ Книга успешно возвращена! Теперь вы можете оставить отзыв.</div>
    <?php endif; ?>
    <?php if ($reviewSuccess): ?>
        <div class="success-message">✅ Отзыв сохранён!</div>
    <?php endif; ?>
    <?php if ($reviewError): ?>
        <div class="error-message">❌ <?= htmlspecialchars($reviewError) ?></div>
    <?php endif; ?>

    <h3>📚 Мои бронирования (<?= count($reservations) ?>)</h3>
    <?php if (empty($reservations)): ?>
        <div class="empty-state"><p>У вас нет бронирований</p><a href="catalog.php" class="link-primary">Перейти в каталог</a></div>
    <?php else: ?>
        <div class="loans-list">
            <?php foreach ($reservations as $res): ?>
                <?php $canReview = isset($canReviewMap[(int)$res['id_reservation']]) && $canReviewMap[(int)$res['id_reservation']]; ?>
                <div class="loan-card status-<?= $res['status'] ?>">
                    <div class="loan-info">
                        <h4><?= htmlspecialchars($res['title']) ?></h4>
                        <p class="text-muted"><?= htmlspecialchars($res['last_name'] . ' ' . $res['first_name']) ?></p>
                        <div class="loan-meta">
                            <span>📅 Забронирована: <?= date('d.m.Y', strtotime($res['reservation_date'])) ?></span>
                            <span>⏰ Вернуть до: <?= date('d.m.Y', strtotime($res['return_date'])) ?></span>
                            <?php if ($res['actual_return_date']): ?>
                                <span>✅ Возвращена: <?= date('d.m.Y', strtotime($res['actual_return_date'])) ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="status-badge reservation-status-<?= $res['status'] ?>">
                            <?php
                            $statusNames = ['pending' => 'Ожидает подтверждения', 'confirmed' => 'Подтверждена', 'completed' => 'Завершена', 'cancelled' => 'Отменена', 'overdue' => 'Просрочена'];
                            echo htmlspecialchars($statusNames[$res['status']] ?? $res['status']);
                            ?>
                        </span>
                    </div>
                    <div class="loan-actions">
                        <?php if ($res['status'] === 'confirmed'): ?>
                            <form method="POST" action="my_reservations.php" onsubmit="return confirm('Вернуть книгу?');" style="display:inline">
                                <input type="hidden" name="reservation_id" value="<?= (int)$res['id_reservation'] ?>">
                                <button type="submit" name="return_book" class="btn btn-primary">Вернуть</button>
                            </form>
                        <?php elseif ($res['status'] === 'pending'): ?>
                            <span class="text-muted">Ожидает подтверждения библиотекаря</span>
                        <?php elseif ($res['status'] === 'completed'): ?>
                            <?php if ($canReview): ?>
                                <button type="button" class="btn btn-primary" onclick="openReviewModal(<?= (int)$res['id_reservation'] ?>, '<?= addslashes($res['title']) ?>')">⭐ Оставить отзыв</button>
                            <?php else: ?>
                                <span class="text-muted">✅ Отзыв уже оставлен</span>
                            <?php endif; ?>
                        <?php elseif ($res['status'] === 'cancelled'): ?>
                            <span class="text-muted">Отменено</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h3>⭐ Мои отзывы (<?= count($myReviews) ?>)</h3>
    <?php if (empty($myReviews)): ?>
        <p class="text-muted">Вы ещё не оставляли отзывов</p>
    <?php else: ?>
        <div class="reviews-list">
            <?php foreach ($myReviews as $rev): ?>
                <div class="review-card">
                    <div class="review-header">
                        <strong><?= htmlspecialchars($rev['title']) ?></strong>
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
        </div>
    <?php endif; ?>
</section>

<!-- Модальное окно отзыва -->
<div id="reviewModal" class="modal-overlay" style="display:none;">
    <div class="modal-content">
        <h3>Оставить отзыв</h3>
        <p id="reviewBookTitle" style="margin-bottom:15px; color:#6c757d;"></p>
        <form method="POST" action="my_reservations.php">
            <input type="hidden" name="reservation_id" id="reviewReservationId" value="">
            <div class="form-group">
                <label>Оценка (1-5):</label>
                <input type="number" name="stars" id="reviewStars" min="1" max="5" value="5" required
                       style="width: 80px; padding: 8px 12px; font-size: 16px; text-align: center;">
            </div>
            <div class="form-group">
                <label>Комментарий:</label>
                <textarea name="comment" id="reviewComment" rows="4" placeholder="Ваш отзыв..." required></textarea>
            </div>
            <div class="modal-buttons">
                <button type="submit" name="submit_review" class="btn btn-primary">Сохранить</button>
                <button type="button" class="btn" onclick="closeReviewModal()">Отмена</button>
            </div>
        </form>
    </div>
</div>

<script>
function openReviewModal(reservationId, bookTitle) {
    document.getElementById('reviewReservationId').value = reservationId;
    document.getElementById('reviewBookTitle').textContent = 'Книга: ' + bookTitle;
    document.getElementById('reviewStars').value = 5;
    document.getElementById('reviewComment').value = '';
    document.getElementById('reviewModal').style.display = 'flex';
}
function closeReviewModal() {
    document.getElementById('reviewModal').style.display = 'none';
}
document.getElementById('reviewModal').addEventListener('click', function(e) {
    if (e.target === this) closeReviewModal();
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';