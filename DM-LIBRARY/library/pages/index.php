<?php
session_start();

$title       = 'Библиотека Энергетик — Главная';
$page_title  = '';
$breadcrumbs = ['Главная' => ''];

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

require_once __DIR__ . '/../helpers/db.php';
$pdo = db_connect();

$news = $pdo->query("SELECT * FROM news WHERE is_active = 1 ORDER BY published_at DESC LIMIT 3")->fetchAll();

$books = $pdo->query("
    SELECT b.*, a.last_name, a.first_name,
           (SELECT COUNT(*) FROM reviews r WHERE r.book_id = b.id_book) as review_count,
           (SELECT AVG(rating) FROM reviews r WHERE r.book_id = b.id_book) as avg_rating
    FROM books b
    LEFT JOIN authors a ON b.author_id = a.id_author
    ORDER BY review_count DESC, b.id_book ASC
    LIMIT 6
")->fetchAll();

ob_start();
?>

<section class="hero">
    <div class="hero-inner">
        <h2 class="hero-title">Библиотека «Энергетик»</h2>
        <p class="hero-text">
            Добро пожаловать! Бронируйте книги онлайн, получайте подтверждения от библиотекаря
            и оставляйте отзывы после прочтения.
        </p>

        <div class="slider" id="mainSlider">
            <div class="slider-track" id="sliderTrack">
                <img src="/DM-LIBRARY/library/media/book.jpg" alt="Слайд 1">
                <img src="/DM-LIBRARY/library/media/books.jpg" alt="Слайд 2">
                <img src="/DM-LIBRARY/library/media/booooks.jpg" alt="Слайд 3">
            </div>
            <div class="slider-dots" id="sliderDots">
                <span class="dot active" data-slide="0"></span>
                <span class="dot" data-slide="1"></span>
                <span class="dot" data-slide="2"></span>
            </div>
        </div>
    </div>
</section>

<section class="news-section">
    <h2 class="section-title">📰 Новости библиотеки</h2>
    <div class="news-grid">
        <?php foreach ($news as $item): ?>
            <div class="news-card">
                <h3><?= htmlspecialchars($item['title']) ?></h3>
                <p><?= htmlspecialchars($item['content']) ?></p>
                <small class="text-muted"><?= date('d.m.Y', strtotime($item['published_at'])) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="books-section">
    <h2 class="section-title">📖 Популярные книги</h2>
    <div class="books-grid">
        <?php foreach ($books as $book): ?>
            <div class="book-card">
                <div class="book-cover-placeholder">📕</div>
                <h3><?= htmlspecialchars($book['title']) ?></h3>
                <p class="book-author"><?= htmlspecialchars($book['last_name'] . ' ' . $book['first_name']) ?></p>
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
                <a href="book.php?id=<?= (int)$book['id_book'] ?>" class="btn btn-primary btn-block">Забронировать</a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';