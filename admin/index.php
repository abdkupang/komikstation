<?php
/**
 * Admin Dashboard - KomikStation
 */
$pageTitle = 'Dashboard';
require_once 'header.php';

// Stats
$totalComics = fetchOne("SELECT COUNT(*) as c FROM comics")['c'];
$totalUsers = fetchOne("SELECT COUNT(*) as c FROM users")['c'];
$totalChapters = fetchOne("SELECT COUNT(*) as c FROM chapters")['c'];
$totalComments = fetchOne("SELECT COUNT(*) as c FROM comments")['c'];
$totalViews = fetchOne("SELECT COALESCE(SUM(view_count), 0) as c FROM comics")['c'];
$totalRatings = fetchOne("SELECT COUNT(*) as c FROM ratings")['c'];

// Recent comics
$recentComics = fetchAll("SELECT c.*, COALESCE(AVG(r.score),0) as avg_rating FROM comics c LEFT JOIN ratings r ON c.id = r.comic_id GROUP BY c.id ORDER BY c.created_at DESC LIMIT 5");

// Recent comments
$recentComments = fetchAll("
    SELECT cm.*, u.username, co.title as comic_title
    FROM comments cm 
    JOIN users u ON cm.user_id = u.id 
    JOIN comics co ON cm.comic_id = co.id 
    ORDER BY cm.created_at DESC LIMIT 5
");
?>

<div class="admin-header">
    <h1>Dashboard</h1>
    <div class="admin-header-actions">
        <span style="color:var(--text-muted);font-size:0.85rem">Selamat datang, <strong style="color:var(--accent-primary)"><?= e($adminUser['username']) ?></strong></span>
    </div>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon comics">📚</div>
        <div class="stat-info">
            <h3><?= number_format($totalComics) ?></h3>
            <p>Total Komik</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon users">👤</div>
        <div class="stat-info">
            <h3><?= number_format($totalUsers) ?></h3>
            <p>Total Pengguna</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon chapters">📄</div>
        <div class="stat-info">
            <h3><?= number_format($totalChapters) ?></h3>
            <p>Total Chapter</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon comments">💬</div>
        <div class="stat-info">
            <h3><?= number_format($totalComments) ?></h3>
            <p>Total Komentar</p>
        </div>
    </div>
</div>

<!-- Extra stats row -->
<div class="stats-grid" style="margin-bottom:30px">
    <div class="stat-card">
        <div class="stat-icon comics">👁️</div>
        <div class="stat-info">
            <h3><?= number_format($totalViews) ?></h3>
            <p>Total Views</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon comments">⭐</div>
        <div class="stat-info">
            <h3><?= number_format($totalRatings) ?></h3>
            <p>Total Rating</p>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">
    <!-- Recent Comics -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>Komik Terbaru</h2>
            <a href="<?= baseUrl('admin/comics.php') ?>" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Komik</th>
                    <th>Origin</th>
                    <th>Rating</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentComics as $c): ?>
                <tr>
                    <td>
                        <div class="comic-cell">
                            <img class="comic-thumb" src="<?= e($c['cover_image'] ?: 'https://placehold.co/42x56/1a1a2e/00f0ff?text=?') ?>" alt="">
                            <div>
                                <div class="comic-title"><?= e($c['title']) ?></div>
                                <div class="comic-slug"><?= e($c['slug']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge badge-origin"><?= strtoupper(e($c['origin'])) ?></span></td>
                    <td>⭐ <?= number_format($c['avg_rating'], 1) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Recent Comments -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>Komentar Terbaru</h2>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Komentar</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentComments as $c): ?>
                <tr>
                    <td style="font-weight:600"><?= e($c['username']) ?></td>
                    <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= e($c['body']) ?>">
                        <small style="color:var(--accent-primary)"><?= e($c['comic_title']) ?></small><br>
                        <?= e(mb_substr($c['body'], 0, 50)) ?>...
                    </td>
                    <td style="white-space:nowrap;color:var(--text-muted)"><?= timeAgo($c['created_at']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
