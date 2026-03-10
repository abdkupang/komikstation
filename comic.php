<?php
/**
 * Comic Detail Page - KomikStation
 * Shows comic info, chapters, rating widget, comments, bookmark
 */
require_once 'includes/header.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) { header('Location: ' . baseUrl()); exit; }

// Get comic
$comic = fetchOne("SELECT * FROM comics WHERE slug = ?", [$slug]);
if (!$comic) {
    http_response_code(404);
    echo '<div class="container" style="padding:60px 20px;text-align:center"><h2>Komik tidak ditemukan</h2><a href="' . baseUrl() . '" class="btn btn-primary" style="margin-top:16px">Kembali</a></div>';
    require_once 'includes/footer.php';
    exit;
}

// Increment view count
query("UPDATE comics SET view_count = view_count + 1 WHERE id = ?", [$comic['id']]);

$pageTitle = $comic['title'];

// Genres
$genres = fetchAll("SELECT g.name, g.slug FROM genres g JOIN comic_genre cg ON g.id = cg.genre_id WHERE cg.comic_id = ?", [$comic['id']]);

// Chapters
$chapters = fetchAll("SELECT * FROM chapters WHERE comic_id = ? ORDER BY chapter_number DESC", [$comic['id']]);

// Rating
$ratingData = fetchOne("SELECT COALESCE(AVG(score), 0) as avg, COUNT(*) as count FROM ratings WHERE comic_id = ?", [$comic['id']]);
$userRating = 0;
if (isLoggedIn()) {
    $ur = fetchOne("SELECT score FROM ratings WHERE user_id = ? AND comic_id = ?", [$_SESSION['user_id'], $comic['id']]);
    if ($ur) $userRating = $ur['score'];
}

// Bookmark status
$isBookmarked = false;
if (isLoggedIn()) {
    $isBookmarked = (bool) fetchOne("SELECT id FROM bookmarks WHERE user_id = ? AND comic_id = ?", [$_SESSION['user_id'], $comic['id']]);
}

// Comments
$comments = fetchAll("SELECT c.*, u.username, u.avatar FROM comments c JOIN users u ON c.user_id = u.id WHERE c.comic_id = ? AND c.chapter_id IS NULL ORDER BY c.created_at DESC LIMIT 50", [$comic['id']]);

// First chapter
$firstChapter = fetchOne("SELECT chapter_number FROM chapters WHERE comic_id = ? ORDER BY chapter_number ASC LIMIT 1", [$comic['id']]);
?>

<!-- Comic Hero -->
<section class="comic-hero">
    <div class="comic-hero-bg" style="background-image: url('<?= e($comic['cover_image'] ?: 'https://placehold.co/1200x600/1a1a2e/00f0ff?text=' . urlencode($comic['title'])) ?>')"></div>
    <div class="comic-hero-overlay"></div>
    <div class="comic-hero-content container">
        <div class="comic-cover-wrapper">
            <img src="<?= e($comic['cover_image'] ?: 'https://placehold.co/260x370/1a1a2e/00f0ff?text=' . urlencode($comic['title'])) ?>" alt="<?= e($comic['title']) ?>">
        </div>
        <div class="comic-detail">
            <div class="slide-badges">
                <span class="badge badge-origin"><?= strtoupper(e($comic['origin'])) ?></span>
                <span class="badge badge-status <?= $comic['status'] ?>"><?= ucfirst(e($comic['status'])) ?></span>
            </div>
            <h1><?= e($comic['title']) ?></h1>
            <div class="comic-meta-row">
                <span class="meta-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                    <?= number_format($ratingData['avg'], 1) ?>
                </span>
                <span class="meta-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    <?= number_format($comic['view_count']) ?> dilihat
                </span>
                <span class="meta-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    <?= e($comic['author']) ?>
                </span>
                <span class="meta-item"><?= count($chapters) ?> Chapter</span>
            </div>
            <p class="comic-description"><?= nl2br(e($comic['description'])) ?></p>
            <div class="slide-genres" style="margin-bottom:20px">
                <?php foreach ($genres as $g): ?>
                    <a href="<?= baseUrl('browse.php?genre=' . $g['slug']) ?>" class="genre-pill"><?= e($g['name']) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="comic-actions">
                <?php if ($firstChapter): ?>
                    <a href="<?= baseUrl('reader.php?slug=' . $comic['slug'] . '&chapter=' . $firstChapter['chapter_number']) ?>" class="btn btn-primary btn-lg">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                        Mulai Baca
                    </a>
                <?php endif; ?>
                <button class="bookmark-btn <?= $isBookmarked ? 'bookmarked' : '' ?>" data-comic-id="<?= $comic['id'] ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="<?= $isBookmarked ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                    <span class="bookmark-label"><?= $isBookmarked ? 'Bookmarked' : 'Bookmark' ?></span>
                </button>
            </div>
        </div>
    </div>
</section>

<!-- Info Grid -->
<section class="container" style="padding: 24px 20px">
    <div class="comic-info-grid">
        <div class="info-item">
            <div class="info-label">Author</div>
            <div class="info-value"><?= e($comic['author']) ?></div>
        </div>
        <div class="info-item">
            <div class="info-label">Artist</div>
            <div class="info-value"><?= e($comic['artist'] ?: $comic['author']) ?></div>
        </div>
        <div class="info-item">
            <div class="info-label">Status</div>
            <div class="info-value"><?= ucfirst(e($comic['status'])) ?></div>
        </div>
        <div class="info-item">
            <div class="info-label">Tahun</div>
            <div class="info-value"><?= e($comic['published_year'] ?: '-') ?></div>
        </div>
        <div class="info-item">
            <div class="info-label">Origin</div>
            <div class="info-value"><?= ucfirst(e($comic['origin'])) ?></div>
        </div>
        <div class="info-item">
            <div class="info-label">Total Chapter</div>
            <div class="info-value"><?= count($chapters) ?></div>
        </div>
    </div>
</section>

<!-- Tabs: Chapters & Comments -->
<section class="container" style="padding: 0 20px 40px">
    <!-- Rating Widget -->
    <div class="rating-widget" data-comic-id="<?= $comic['id'] ?>">
        <div>
            <div class="rating-avg"><?= number_format($ratingData['avg'], 1) ?></div>
            <div class="rating-count"><?= $ratingData['count'] ?> rating</div>
        </div>
        <div>
            <div class="rating-stars" data-user-rating="<?= $userRating ?>">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <span class="star <?= $i <= $userRating ? 'active' : '' ?>" data-value="<?= $i ?>">★</span>
                <?php endfor; ?>
            </div>
            <div style="font-size:0.8rem;color:var(--text-muted);margin-top:4px">
                <?= isLoggedIn() ? 'Klik untuk memberi rating' : '<a href="' . baseUrl('login.php') . '" style="color:var(--accent-primary)">Login</a> untuk memberi rating' ?>
            </div>
        </div>
    </div>

    <div class="detail-tabs">
        <button class="detail-tab active" data-tab="chapters-tab">📖 Chapters (<?= count($chapters) ?>)</button>
        <button class="detail-tab" data-tab="comments-tab">💬 Komentar (<?= count($comments) ?>)</button>
    </div>

    <!-- Chapters Tab -->
    <div class="tab-content active" id="chapters-tab">
        <?php if (empty($chapters)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <h3>Belum ada chapter</h3>
            </div>
        <?php else: ?>
            <ul class="chapter-list">
                <?php foreach ($chapters as $ch): ?>
                <li>
                    <a href="<?= baseUrl('reader.php?slug=' . $comic['slug'] . '&chapter=' . $ch['chapter_number']) ?>" class="chapter-item">
                        <div class="chapter-info">
                            <span class="chapter-number">Ch. <?= $ch['chapter_number'] ?></span>
                            <span class="chapter-title-text"><?= e($ch['title'] ?: '') ?></span>
                        </div>
                        <span class="chapter-date"><?= timeAgo($ch['created_at']) ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <!-- Comments Tab -->
    <div class="tab-content" id="comments-tab">
        <div class="comments-section">
            <?php if (isLoggedIn()): ?>
                <form class="comment-form" id="comment-form" data-comic-id="<?= $comic['id'] ?>">
                    <textarea placeholder="Tulis komentar..." required></textarea>
                    <button type="submit" class="btn btn-primary">Kirim Komentar</button>
                </form>
            <?php else: ?>
                <div class="alert alert-error" style="text-align:center">
                    <a href="<?= baseUrl('login.php') ?>" style="color:var(--accent-primary);font-weight:600">Login</a> untuk berkomentar
                </div>
            <?php endif; ?>

            <div class="comment-list">
                <?php if (empty($comments)): ?>
                    <div class="empty-state" style="padding:40px">
                        <div class="empty-state-icon">💬</div>
                        <h3>Belum ada komentar</h3>
                        <p>Jadilah yang pertama berkomentar!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($comments as $comment): ?>
                        <div class="comment-item">
                            <div class="comment-header">
                                <div class="user-avatar" style="width:28px;height:28px;font-size:0.7rem"><?= strtoupper(substr($comment['username'], 0, 1)) ?></div>
                                <span class="comment-username"><?= e($comment['username']) ?></span>
                                <span class="comment-time"><?= timeAgo($comment['created_at']) ?></span>
                            </div>
                            <div class="comment-body"><?= nl2br(e($comment['body'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
