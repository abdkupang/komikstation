<?php
/**
 * Homepage - KomikStation
 * Shows featured comics, latest, popular, recommendations
 */
$pageTitle = 'Baca Komik Online Gratis';
require_once 'includes/header.php';

// Featured/Recommended comics (highest rated)
$featured = fetchAll("
    SELECT c.*, COALESCE(AVG(r.score), 0) as avg_rating, COUNT(r.id) as rating_count
    FROM comics c
    LEFT JOIN ratings r ON c.id = r.comic_id
    GROUP BY c.id
    ORDER BY avg_rating DESC, view_count DESC
    LIMIT 5
");

// Latest updated
$latest = fetchAll("
    SELECT c.*, ch.latest_chapter, ch.latest_date
    FROM comics c
    LEFT JOIN (
        SELECT comic_id, MAX(chapter_number) as latest_chapter, MAX(created_at) as latest_date
        FROM chapters GROUP BY comic_id
    ) ch ON c.id = ch.comic_id
    ORDER BY ch.latest_date DESC
    LIMIT 12
");

// Popular (most views)
$popular = fetchAll("SELECT * FROM comics ORDER BY view_count DESC LIMIT 12");

// Manga
$manga = fetchAll("SELECT * FROM comics WHERE origin = 'manga' ORDER BY view_count DESC LIMIT 6");

// Manhwa
$manhwa = fetchAll("SELECT * FROM comics WHERE origin = 'manhwa' ORDER BY view_count DESC LIMIT 6");

// Manhua
$manhua = fetchAll("SELECT * FROM comics WHERE origin = 'manhua' ORDER BY view_count DESC LIMIT 6");

// Get genres for each comic (helper)
function getComicGenres(int $comicId): array {
    return fetchAll("SELECT g.name, g.slug FROM genres g JOIN comic_genre cg ON g.id = cg.genre_id WHERE cg.comic_id = ?", [$comicId]);
}

// Get average rating
function getAvgRating(int $comicId): array {
    return fetchOne("SELECT COALESCE(AVG(score), 0) as avg, COUNT(*) as count FROM ratings WHERE comic_id = ?", [$comicId]);
}
?>

<!-- Hero Slider -->
<section class="hero-slider" id="hero-slider">
    <div class="slider-wrapper">
        <?php foreach ($featured as $i => $comic): 
            $rating = getAvgRating($comic['id']);
            $genres = getComicGenres($comic['id']);
        ?>
        <div class="slide <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>">
            <div class="slide-bg" style="background-image: url('<?= e($comic['cover_image'] ?: 'https://placehold.co/1200x600/1a1a2e/00f0ff?text=' . urlencode($comic['title'])) ?>')"></div>
            <div class="slide-overlay"></div>
            <div class="slide-content container">
                <div class="slide-info">
                    <div class="slide-badges">
                        <span class="badge badge-origin"><?= strtoupper(e($comic['origin'])) ?></span>
                        <span class="badge badge-status <?= $comic['status'] ?>"><?= ucfirst(e($comic['status'])) ?></span>
                    </div>
                    <h2 class="slide-title"><?= e($comic['title']) ?></h2>
                    <div class="slide-meta">
                        <span class="meta-item">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                            <?= number_format($rating['avg'], 1) ?>
                        </span>
                        <span class="meta-item">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <?= number_format($comic['view_count']) ?>
                        </span>
                        <span class="meta-item"><?= e($comic['author']) ?></span>
                    </div>
                    <p class="slide-desc"><?= e(mb_substr($comic['description'], 0, 150)) ?>...</p>
                    <div class="slide-genres">
                        <?php foreach (array_slice($genres, 0, 4) as $g): ?>
                            <span class="genre-pill"><?= e($g['name']) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <a href="<?= baseUrl('comic.php?slug=' . $comic['slug']) ?>" class="btn btn-primary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                        Baca Sekarang
                    </a>
                </div>
                <div class="slide-cover">
                    <img src="<?= e($comic['cover_image'] ?: 'https://placehold.co/300x420/1a1a2e/00f0ff?text=' . urlencode($comic['title'])) ?>" alt="<?= e($comic['title']) ?>">
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="slider-controls">
        <button class="slider-btn prev" id="slider-prev">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
        </button>
        <div class="slider-dots">
            <?php for ($i = 0; $i < count($featured); $i++): ?>
                <button class="dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>"></button>
            <?php endfor; ?>
        </div>
        <button class="slider-btn next" id="slider-next">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
    </div>
</section>

<!-- Quick Origin Filter Tabs -->
<section class="origin-tabs container">
    <div class="tabs-wrapper">
        <a href="<?= baseUrl('browse.php') ?>" class="tab-item active">
            <span class="tab-icon">🔥</span> Semua
        </a>
        <a href="<?= baseUrl('browse.php?origin=manga') ?>" class="tab-item">
            <span class="tab-icon">🇯🇵</span> Manga
        </a>
        <a href="<?= baseUrl('browse.php?origin=manhwa') ?>" class="tab-item">
            <span class="tab-icon">🇰🇷</span> Manhwa
        </a>
        <a href="<?= baseUrl('browse.php?origin=manhua') ?>" class="tab-item">
            <span class="tab-icon">🇨🇳</span> Manhua
        </a>
    </div>
</section>

<!-- Latest Updates -->
<section class="section container">
    <div class="section-header">
        <h2 class="section-title">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Komik Terbaru
        </h2>
        <a href="<?= baseUrl('browse.php?sort=latest') ?>" class="see-all">Lihat Semua →</a>
    </div>
    <div class="comic-grid">
        <?php foreach ($latest as $comic): 
            $genres = getComicGenres($comic['id']);
            $rating = getAvgRating($comic['id']);
        ?>
        <a href="<?= baseUrl('comic.php?slug=' . $comic['slug']) ?>" class="comic-card">
            <div class="card-cover">
                <img src="<?= e($comic['cover_image'] ?: 'https://placehold.co/280x380/1a1a2e/00f0ff?text=' . urlencode($comic['title'])) ?>" alt="<?= e($comic['title']) ?>" loading="lazy">
                <div class="card-badges">
                    <span class="badge badge-origin"><?= strtoupper(e($comic['origin'])) ?></span>
                </div>
                <div class="card-rating">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                    <?= number_format($rating['avg'], 1) ?>
                </div>
                <?php if (isset($comic['latest_chapter'])): ?>
                <div class="card-chapter">Ch. <?= $comic['latest_chapter'] ?></div>
                <?php endif; ?>
            </div>
            <div class="card-info">
                <h3 class="card-title"><?= e($comic['title']) ?></h3>
                <div class="card-genres">
                    <?php foreach (array_slice($genres, 0, 2) as $g): ?>
                        <span><?= e($g['name']) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Popular / Trending -->
<section class="section container">
    <div class="section-header">
        <h2 class="section-title">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
            Terlaris
        </h2>
        <a href="<?= baseUrl('browse.php?sort=popular') ?>" class="see-all">Lihat Semua →</a>
    </div>
    <div class="comic-grid">
        <?php foreach ($popular as $comic): 
            $genres = getComicGenres($comic['id']);
            $rating = getAvgRating($comic['id']);
        ?>
        <a href="<?= baseUrl('comic.php?slug=' . $comic['slug']) ?>" class="comic-card">
            <div class="card-cover">
                <img src="<?= e($comic['cover_image'] ?: 'https://placehold.co/280x380/1a1a2e/00f0ff?text=' . urlencode($comic['title'])) ?>" alt="<?= e($comic['title']) ?>" loading="lazy">
                <div class="card-badges">
                    <span class="badge badge-origin"><?= strtoupper(e($comic['origin'])) ?></span>
                </div>
                <div class="card-rating">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                    <?= number_format($rating['avg'], 1) ?>
                </div>
            </div>
            <div class="card-info">
                <h3 class="card-title"><?= e($comic['title']) ?></h3>
                <div class="card-genres">
                    <?php foreach (array_slice($genres, 0, 2) as $g): ?>
                        <span><?= e($g['name']) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- By Origin: Manga -->
<section class="section container">
    <div class="section-header">
        <h2 class="section-title"><span class="tab-icon">🇯🇵</span> Manga Populer</h2>
        <a href="<?= baseUrl('browse.php?origin=manga') ?>" class="see-all">Lihat Semua →</a>
    </div>
    <div class="comic-scroll">
        <?php foreach ($manga as $comic): 
            $rating = getAvgRating($comic['id']);
        ?>
        <a href="<?= baseUrl('comic.php?slug=' . $comic['slug']) ?>" class="comic-card comic-card-sm">
            <div class="card-cover">
                <img src="<?= e($comic['cover_image'] ?: 'https://placehold.co/220x310/1a1a2e/00f0ff?text=' . urlencode($comic['title'])) ?>" alt="<?= e($comic['title']) ?>" loading="lazy">
                <div class="card-rating">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                    <?= number_format($rating['avg'], 1) ?>
                </div>
            </div>
            <div class="card-info">
                <h3 class="card-title"><?= e($comic['title']) ?></h3>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- By Origin: Manhwa -->
<section class="section container">
    <div class="section-header">
        <h2 class="section-title"><span class="tab-icon">🇰🇷</span> Manhwa Populer</h2>
        <a href="<?= baseUrl('browse.php?origin=manhwa') ?>" class="see-all">Lihat Semua →</a>
    </div>
    <div class="comic-scroll">
        <?php foreach ($manhwa as $comic): 
            $rating = getAvgRating($comic['id']);
        ?>
        <a href="<?= baseUrl('comic.php?slug=' . $comic['slug']) ?>" class="comic-card comic-card-sm">
            <div class="card-cover">
                <img src="<?= e($comic['cover_image'] ?: 'https://placehold.co/220x310/1a1a2e/00f0ff?text=' . urlencode($comic['title'])) ?>" alt="<?= e($comic['title']) ?>" loading="lazy">
                <div class="card-rating">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                    <?= number_format($rating['avg'], 1) ?>
                </div>
            </div>
            <div class="card-info">
                <h3 class="card-title"><?= e($comic['title']) ?></h3>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- By Origin: Manhua -->
<section class="section container">
    <div class="section-header">
        <h2 class="section-title"><span class="tab-icon">🇨🇳</span> Manhua Populer</h2>
        <a href="<?= baseUrl('browse.php?origin=manhua') ?>" class="see-all">Lihat Semua →</a>
    </div>
    <div class="comic-scroll">
        <?php foreach ($manhua as $comic): 
            $rating = getAvgRating($comic['id']);
        ?>
        <a href="<?= baseUrl('comic.php?slug=' . $comic['slug']) ?>" class="comic-card comic-card-sm">
            <div class="card-cover">
                <img src="<?= e($comic['cover_image'] ?: 'https://placehold.co/220x310/1a1a2e/00f0ff?text=' . urlencode($comic['title'])) ?>" alt="<?= e($comic['title']) ?>" loading="lazy">
                <div class="card-rating">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                    <?= number_format($rating['avg'], 1) ?>
                </div>
            </div>
            <div class="card-info">
                <h3 class="card-title"><?= e($comic['title']) ?></h3>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
