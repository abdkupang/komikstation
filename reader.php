<?php
/**
 * Chapter Reader - KomikStation
 * Full-width vertical image reader with chapter navigation
 */
require_once 'config/database.php';
require_once 'includes/auth.php';

$slug = $_GET['slug'] ?? '';
$chapterNum = $_GET['chapter'] ?? '';

if (!$slug || !$chapterNum) { header('Location: ' . baseUrl()); exit; }

// Get comic
$comic = fetchOne("SELECT * FROM comics WHERE slug = ?", [$slug]);
if (!$comic) { header('Location: ' . baseUrl()); exit; }

// Get current chapter
$chapter = fetchOne("SELECT * FROM chapters WHERE comic_id = ? AND chapter_number = ?", [$comic['id'], $chapterNum]);
if (!$chapter) {
    header('Location: ' . baseUrl('comic.php?slug=' . $slug));
    exit;
}

// All chapters for nav dropdown
$allChapters = fetchAll("SELECT id, chapter_number, title FROM chapters WHERE comic_id = ? ORDER BY chapter_number ASC", [$comic['id']]);

// Previous/Next chapter
$prevChapter = fetchOne("SELECT chapter_number FROM chapters WHERE comic_id = ? AND chapter_number < ? ORDER BY chapter_number DESC LIMIT 1", [$comic['id'], $chapterNum]);
$nextChapter = fetchOne("SELECT chapter_number FROM chapters WHERE comic_id = ? AND chapter_number > ? ORDER BY chapter_number ASC LIMIT 1", [$comic['id'], $chapterNum]);

// Pages
$pages = fetchAll("SELECT * FROM pages WHERE chapter_id = ? ORDER BY page_number ASC", [$chapter['id']]);

$pageTitle = $comic['title'] . ' - Chapter ' . $chapterNum;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — KomikStation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= baseUrl('assets/css/style.css') ?>">
    <style>
        body { background: #000; }
        .main-content { margin-top: 0; }
    </style>
</head>
<body>
    <!-- Reader Header -->
    <header class="reader-header" id="reader-header">
        <div class="reader-nav-info">
            <a href="<?= baseUrl('comic.php?slug=' . $comic['slug']) ?>" class="reader-back">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                Kembali
            </a>
            <span class="reader-title"><?= e($comic['title']) ?> — Ch. <?= e($chapterNum) ?></span>
        </div>
        <div class="chapter-nav">
            <?php if ($prevChapter): ?>
                <a href="<?= baseUrl('reader.php?slug=' . $comic['slug'] . '&chapter=' . $prevChapter['chapter_number']) ?>" class="chapter-nav-btn" id="prev-chapter" title="Chapter sebelumnya">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                </a>
            <?php else: ?>
                <button class="chapter-nav-btn" disabled><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg></button>
            <?php endif; ?>

            <select class="chapter-select" onchange="window.location.href=this.value">
                <?php foreach ($allChapters as $ch): ?>
                    <option value="<?= baseUrl('reader.php?slug=' . $comic['slug'] . '&chapter=' . $ch['chapter_number']) ?>" <?= $ch['chapter_number'] == $chapterNum ? 'selected' : '' ?>>
                        Ch. <?= $ch['chapter_number'] ?><?= $ch['title'] ? ' - ' . e($ch['title']) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if ($nextChapter): ?>
                <a href="<?= baseUrl('reader.php?slug=' . $comic['slug'] . '&chapter=' . $nextChapter['chapter_number']) ?>" class="chapter-nav-btn" id="next-chapter" title="Chapter selanjutnya">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            <?php else: ?>
                <button class="chapter-nav-btn" disabled><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg></button>
            <?php endif; ?>
        </div>
    </header>

    <!-- Reader Pages -->
    <div class="reader-container">
        <?php if (empty($pages)): ?>
            <div class="empty-state" style="color:#fff; padding:80px 20px">
                <div class="empty-state-icon">📄</div>
                <h3>Halaman belum tersedia</h3>
            </div>
        <?php else: ?>
            <?php foreach ($pages as $p): ?>
                <img src="<?= e($p['image_url']) ?>" alt="Page <?= $p['page_number'] ?>" loading="lazy" style="width:100%">
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Bottom Navigation -->
    <div class="reader-bottom-nav">
        <?php if ($prevChapter): ?>
            <a href="<?= baseUrl('reader.php?slug=' . $comic['slug'] . '&chapter=' . $prevChapter['chapter_number']) ?>" class="btn btn-outline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                Chapter Sebelumnya
            </a>
        <?php endif; ?>
        
        <a href="<?= baseUrl('comic.php?slug=' . $comic['slug']) ?>" class="btn btn-outline">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
            Daftar Chapter
        </a>

        <?php if ($nextChapter): ?>
            <a href="<?= baseUrl('reader.php?slug=' . $comic['slug'] . '&chapter=' . $nextChapter['chapter_number']) ?>" class="btn btn-primary">
                Chapter Selanjutnya
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
            </a>
        <?php endif; ?>
    </div>

    <script src="<?= baseUrl('assets/js/main.js') ?>"></script>
</body>
</html>
