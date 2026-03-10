<?php
/**
 * Search Page - KomikStation
 * Searches comics by title, description, genre
 */
$pageTitle = 'Cari Komik';
require_once 'includes/header.php';

$q = trim($_GET['q'] ?? '');
$results = [];
$total = 0;

if ($q) {
    $like = '%' . $q . '%';
    $results = fetchAll("
        SELECT DISTINCT c.*, COALESCE(AVG(r.score), 0) as avg_rating
        FROM comics c
        LEFT JOIN ratings r ON c.id = r.comic_id
        LEFT JOIN comic_genre cg ON c.id = cg.comic_id
        LEFT JOIN genres g ON cg.genre_id = g.id
        WHERE c.title LIKE ? OR c.description LIKE ? OR c.author LIKE ? OR g.name LIKE ?
        GROUP BY c.id
        ORDER BY 
            CASE WHEN c.title LIKE ? THEN 0 ELSE 1 END,
            c.view_count DESC
        LIMIT 30
    ", [$like, $like, $like, $like, $like]);
    $total = count($results);
}

function getSearchGenres(int $id): array {
    return fetchAll("SELECT g.name FROM genres g JOIN comic_genre cg ON g.id = cg.genre_id WHERE cg.comic_id = ?", [$id]);
}
?>

<section class="container" style="padding: 30px 20px">
    <div class="search-header">
        <h1>
            <?php if ($q): ?>
                Hasil Pencarian: "<?= e($q) ?>"
            <?php else: ?>
                Cari Komik
            <?php endif; ?>
        </h1>
        <?php if ($q): ?>
            <div class="search-count"><?= $total ?> komik ditemukan</div>
        <?php endif; ?>
    </div>

    <div class="search-page-bar" style="position:relative">
        <form action="<?= baseUrl('search.php') ?>" method="GET">
            <svg style="position:absolute;left:16px;top:50%;transform:translateY(-50%);color:var(--text-muted);pointer-events:none" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            <input type="text" name="q" placeholder="Cari judul, genre, atau author..." value="<?= e($q) ?>" autofocus>
        </form>
    </div>

    <?php if ($q && empty($results)): ?>
        <div class="no-results">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            <h3>Tidak ada hasil untuk "<?= e($q) ?>"</h3>
            <p>Coba kata kunci lain atau periksa ejaan.</p>
        </div>
    <?php elseif (!empty($results)): ?>
        <div class="comic-grid">
            <?php foreach ($results as $comic):
                $genres = getSearchGenres($comic['id']);
            ?>
            <a href="<?= baseUrl('comic.php?slug=' . $comic['slug']) ?>" class="comic-card">
                <div class="card-cover">
                    <img src="<?= e($comic['cover_image'] ?: 'https://placehold.co/280x380/1a1a2e/00f0ff?text=' . urlencode($comic['title'])) ?>" alt="<?= e($comic['title']) ?>" loading="lazy">
                    <div class="card-badges">
                        <span class="badge badge-origin"><?= strtoupper(e($comic['origin'])) ?></span>
                    </div>
                    <div class="card-rating">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                        <?= number_format($comic['avg_rating'], 1) ?>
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
    <?php elseif (!$q): ?>
        <div class="empty-state">
            <div class="empty-state-icon">🔍</div>
            <h3>Mulai Pencarian</h3>
            <p>Ketik judul komik, nama genre, atau author untuk mencari.</p>
        </div>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>
