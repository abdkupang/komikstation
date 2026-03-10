<?php
/**
 * Browse Page - KomikStation
 * Comic listing with filters (genre, origin, status, sort) and pagination
 */
$pageTitle = 'Browse Komik';
require_once 'includes/header.php';

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 18;
$offset = ($page - 1) * $perPage;

// Filters
$genre = $_GET['genre'] ?? '';
$origin = $_GET['origin'] ?? '';
$status = $_GET['status'] ?? '';
$sort = $_GET['sort'] ?? 'latest';

// Build query
$where = [];
$params = [];

if ($genre) {
    $where[] = "c.id IN (SELECT comic_id FROM comic_genre cg JOIN genres g ON cg.genre_id = g.id WHERE g.slug = ?)";
    $params[] = $genre;
}

if ($origin && in_array($origin, ['manga', 'manhwa', 'manhua'])) {
    $where[] = "c.origin = ?";
    $params[] = $origin;
}

if ($status && in_array($status, ['ongoing', 'completed', 'hiatus'])) {
    $where[] = "c.status = ?";
    $params[] = $status;
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Sort
$orderBy = match($sort) {
    'popular' => 'c.view_count DESC',
    'rating' => 'avg_rating DESC',
    'title' => 'c.title ASC',
    'oldest' => 'c.created_at ASC',
    default => 'c.updated_at DESC',
};

// Count total
$countSql = "SELECT COUNT(DISTINCT c.id) as total FROM comics c $whereClause";
$total = fetchOne($countSql, $params)['total'];
$totalPages = max(1, ceil($total / $perPage));

// Fetch comics
$sql = "SELECT c.*, COALESCE(AVG(r.score), 0) as avg_rating 
        FROM comics c 
        LEFT JOIN ratings r ON c.id = r.comic_id 
        $whereClause 
        GROUP BY c.id 
        ORDER BY $orderBy 
        LIMIT $perPage OFFSET $offset";
$comics = fetchAll($sql, $params);

// All genres for filter
$genres = fetchAll("SELECT name, slug FROM genres ORDER BY name");

// Get genres for comic
function getComicGenresB(int $id): array {
    return fetchAll("SELECT g.name, g.slug FROM genres g JOIN comic_genre cg ON g.id = cg.genre_id WHERE cg.comic_id = ?", [$id]);
}

// Build URL with filters
function filterUrl(array $overrides = []): string {
    $params = array_merge($_GET, $overrides);
    unset($params['page']); // reset page on filter change
    if (isset($overrides['page'])) $params['page'] = $overrides['page'];
    return baseUrl('browse.php?' . http_build_query($params));
}
?>

<section class="browse-layout container">
    <!-- Sidebar Filters -->
    <aside class="filter-sidebar">
        <h3 class="filter-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
            Filter
        </h3>

        <div class="filter-group">
            <h4>Origin</h4>
            <div class="filter-options">
                <a href="<?= filterUrl(['origin' => '']) ?>" class="filter-chip <?= !$origin ? 'active' : '' ?>">Semua</a>
                <a href="<?= filterUrl(['origin' => 'manga']) ?>" class="filter-chip <?= $origin === 'manga' ? 'active' : '' ?>">🇯🇵 Manga</a>
                <a href="<?= filterUrl(['origin' => 'manhwa']) ?>" class="filter-chip <?= $origin === 'manhwa' ? 'active' : '' ?>">🇰🇷 Manhwa</a>
                <a href="<?= filterUrl(['origin' => 'manhua']) ?>" class="filter-chip <?= $origin === 'manhua' ? 'active' : '' ?>">🇨🇳 Manhua</a>
            </div>
        </div>

        <div class="filter-group">
            <h4>Status</h4>
            <div class="filter-options">
                <a href="<?= filterUrl(['status' => '']) ?>" class="filter-chip <?= !$status ? 'active' : '' ?>">Semua</a>
                <a href="<?= filterUrl(['status' => 'ongoing']) ?>" class="filter-chip <?= $status === 'ongoing' ? 'active' : '' ?>">Ongoing</a>
                <a href="<?= filterUrl(['status' => 'completed']) ?>" class="filter-chip <?= $status === 'completed' ? 'active' : '' ?>">Completed</a>
                <a href="<?= filterUrl(['status' => 'hiatus']) ?>" class="filter-chip <?= $status === 'hiatus' ? 'active' : '' ?>">Hiatus</a>
            </div>
        </div>

        <div class="filter-group">
            <h4>Genre</h4>
            <div class="filter-options">
                <a href="<?= filterUrl(['genre' => '']) ?>" class="filter-chip <?= !$genre ? 'active' : '' ?>">Semua</a>
                <?php foreach ($genres as $g): ?>
                    <a href="<?= filterUrl(['genre' => $g['slug']]) ?>" class="filter-chip <?= $genre === $g['slug'] ? 'active' : '' ?>"><?= e($g['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="filter-group">
            <h4>Urutkan</h4>
            <select class="filter-select" onchange="window.location.href=this.value">
                <option value="<?= filterUrl(['sort' => 'latest']) ?>" <?= $sort === 'latest' ? 'selected' : '' ?>>Terbaru</option>
                <option value="<?= filterUrl(['sort' => 'popular']) ?>" <?= $sort === 'popular' ? 'selected' : '' ?>>Terpopuler</option>
                <option value="<?= filterUrl(['sort' => 'rating']) ?>" <?= $sort === 'rating' ? 'selected' : '' ?>>Rating Tertinggi</option>
                <option value="<?= filterUrl(['sort' => 'title']) ?>" <?= $sort === 'title' ? 'selected' : '' ?>>Judul A-Z</option>
            </select>
        </div>

        <div class="filter-actions">
            <a href="<?= baseUrl('browse.php') ?>" class="btn btn-outline btn-sm">Reset</a>
        </div>
    </aside>

    <!-- Comic Grid -->
    <div>
        <div class="section-header">
            <h2 class="section-title">
                <?php if ($genre): ?>
                    Genre: <?= e(ucfirst($genre)) ?>
                <?php elseif ($origin): ?>
                    <?= ucfirst(e($origin)) ?>
                <?php else: ?>
                    Semua Komik
                <?php endif; ?>
            </h2>
            <span class="text-muted"><?= $total ?> komik ditemukan</span>
        </div>

        <?php if (empty($comics)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📚</div>
                <h3>Tidak ada komik ditemukan</h3>
                <p>Coba ubah filter atau kata kunci pencarian.</p>
                <a href="<?= baseUrl('browse.php') ?>" class="btn btn-primary">Reset Filter</a>
            </div>
        <?php else: ?>
            <div class="comic-grid">
                <?php foreach ($comics as $comic): 
                    $cGenres = getComicGenresB($comic['id']);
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
                            <?php foreach (array_slice($cGenres, 0, 2) as $g): ?>
                                <span><?= e($g['name']) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="<?= filterUrl(['page' => $page - 1]) ?>" class="page-btn">←</a>
                <?php endif; ?>

                <?php
                $start = max(1, $page - 2);
                $end = min($totalPages, $page + 2);
                if ($start > 1): ?>
                    <a href="<?= filterUrl(['page' => 1]) ?>" class="page-btn">1</a>
                    <?php if ($start > 2): ?><span class="page-btn" style="border:none">...</span><?php endif; ?>
                <?php endif; ?>

                <?php for ($i = $start; $i <= $end; $i++): ?>
                    <a href="<?= filterUrl(['page' => $i]) ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if ($end < $totalPages): ?>
                    <?php if ($end < $totalPages - 1): ?><span class="page-btn" style="border:none">...</span><?php endif; ?>
                    <a href="<?= filterUrl(['page' => $totalPages]) ?>" class="page-btn"><?= $totalPages ?></a>
                <?php endif; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= filterUrl(['page' => $page + 1]) ?>" class="page-btn">→</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
