<?php
/**
 * Admin: Chapters Management - KomikStation
 */
$pageTitle = 'Kelola Chapter';
require_once 'header.php';

$msg = '';
$msgType = '';
$selectedComicId = intval($_GET['comic_id'] ?? 0);

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_chapter') {
        $comicId = intval($_POST['comic_id']);
        $chNum = floatval($_POST['chapter_number']);
        $chTitle = trim($_POST['chapter_title'] ?? '');
        
        if ($comicId && $chNum > 0) {
            $existing = fetchOne("SELECT id FROM chapters WHERE comic_id=? AND chapter_number=?", [$comicId, $chNum]);
            if ($existing) {
                $msg = "Chapter $chNum sudah ada!";
                $msgType = 'error';
            } else {
                insertAndGetId("INSERT INTO chapters (comic_id, chapter_number, title) VALUES (?, ?, ?)", 
                    [$comicId, $chNum, $chTitle ?: "Chapter $chNum"]);
                $msg = "Chapter $chNum berhasil ditambahkan!";
                $msgType = 'success';
                $selectedComicId = $comicId;
            }
        }
    }

    if ($action === 'delete_chapter') {
        $chId = intval($_POST['chapter_id']);
        query("DELETE FROM chapters WHERE id=?", [$chId]);
        $msg = "Chapter berhasil dihapus!";
        $msgType = 'success';
        $selectedComicId = intval($_POST['comic_id']);
    }

    if ($action === 'add_page') {
        $chId = intval($_POST['chapter_id']);
        $pageNum = intval($_POST['page_number']);
        $imageUrl = trim($_POST['image_url'] ?? '');
        
        if ($chId && $pageNum > 0 && $imageUrl) {
            insertAndGetId("INSERT INTO pages (chapter_id, page_number, image_url) VALUES (?, ?, ?)", 
                [$chId, $pageNum, $imageUrl]);
            $msg = "Halaman $pageNum berhasil ditambahkan!";
            $msgType = 'success';
            $selectedComicId = intval($_POST['comic_id']);
        }
    }

    if ($action === 'delete_page') {
        $pgId = intval($_POST['page_id']);
        query("DELETE FROM pages WHERE id=?", [$pgId]);
        $msg = "Halaman berhasil dihapus!";
        $msgType = 'success';
        $selectedComicId = intval($_POST['comic_id']);
    }
}

$allComics = fetchAll("SELECT id, title FROM comics ORDER BY title");

// Get chapters + pages for selected comic
$chapters = [];
if ($selectedComicId) {
    $chapters = fetchAll("
        SELECT ch.*, COUNT(p.id) as page_count 
        FROM chapters ch 
        LEFT JOIN pages p ON ch.id = p.chapter_id 
        WHERE ch.comic_id = ? 
        GROUP BY ch.id 
        ORDER BY ch.chapter_number DESC
    ", [$selectedComicId]);
}

$selectedComic = $selectedComicId ? fetchOne("SELECT title FROM comics WHERE id=?", [$selectedComicId]) : null;
?>

<div class="admin-header">
    <h1>Kelola Chapter</h1>
</div>

<?php if ($msg): ?>
    <div class="alert" style="margin-bottom:20px;padding:12px 18px;border-radius:8px;background:<?= $msgType === 'success' ? 'rgba(0,255,136,0.1)' : 'rgba(255,65,54,0.1)' ?>;color:<?= $msgType === 'success' ? '#00ff88' : '#ff4136' ?>;border:1px solid <?= $msgType === 'success' ? 'rgba(0,255,136,0.2)' : 'rgba(255,65,54,0.2)' ?>">
        <?= e($msg) ?>
    </div>
<?php endif; ?>

<!-- Comic Selector -->
<div class="admin-card" style="margin-bottom:24px">
    <div class="admin-card-header">
        <h2>Pilih Komik</h2>
    </div>
    <div style="padding:18px 22px">
        <form method="GET" style="display:flex;gap:12px;align-items:end">
            <div class="form-group" style="flex:1;margin-bottom:0">
                <label>Komik</label>
                <select name="comic_id" class="form-input" onchange="this.form.submit()">
                    <option value="">-- Pilih Komik --</option>
                    <?php foreach ($allComics as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $selectedComicId == $c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedComicId && $selectedComic): ?>

<!-- Add Chapter -->
<div class="admin-card" style="margin-bottom:24px">
    <div class="admin-card-header">
        <h2>Tambah Chapter — <?= e($selectedComic['title']) ?></h2>
    </div>
    <div style="padding:18px 22px">
        <form method="POST" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap">
            <input type="hidden" name="action" value="add_chapter">
            <input type="hidden" name="comic_id" value="<?= $selectedComicId ?>">
            <div class="form-group" style="margin-bottom:0;width:120px">
                <label>No. Chapter</label>
                <input type="number" name="chapter_number" class="form-input" step="0.1" min="0.1" required placeholder="1">
            </div>
            <div class="form-group" style="margin-bottom:0;flex:1;min-width:200px">
                <label>Judul (opsional)</label>
                <input type="text" name="chapter_title" class="form-input" placeholder="Chapter title...">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">+ Tambah</button>
        </form>
    </div>
</div>

<!-- Chapter List -->
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Daftar Chapter (<?= count($chapters) ?>)</h2>
    </div>
    <?php if (empty($chapters)): ?>
        <div style="padding:30px;text-align:center;color:var(--text-muted)">Belum ada chapter.</div>
    <?php else: ?>
        <?php foreach ($chapters as $ch): ?>
        <div style="border-bottom:1px solid var(--border)">
            <div style="padding:14px 22px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
                <div>
                    <strong>Ch. <?= $ch['chapter_number'] ?></strong>
                    <span style="color:var(--text-muted);margin-left:8px"><?= e($ch['title']) ?></span>
                    <span class="badge" style="margin-left:8px;background:rgba(0,240,255,0.1);color:var(--accent-primary);padding:2px 8px;border-radius:10px;font-size:0.75rem"><?= $ch['page_count'] ?> halaman</span>
                </div>
                <div class="action-btns">
                    <button class="btn-icon" title="Toggle Pages" onclick="this.closest('div[style]').parentElement.querySelector('.chapter-pages').classList.toggle('active')" style="font-size:0.8rem">📄</button>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Hapus chapter ini beserta semua halamannya?')">
                        <input type="hidden" name="action" value="delete_chapter">
                        <input type="hidden" name="chapter_id" value="<?= $ch['id'] ?>">
                        <input type="hidden" name="comic_id" value="<?= $selectedComicId ?>">
                        <button type="submit" class="btn-icon danger" title="Hapus">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </form>
                </div>
            </div>
            <!-- Pages panel -->
            <div class="chapter-pages" style="display:none;padding:0 22px 18px;background:rgba(0,0,0,0.1)">
                <?php $pages = fetchAll("SELECT * FROM pages WHERE chapter_id=? ORDER BY page_number", [$ch['id']]); ?>
                
                <!-- Add page form -->
                <form method="POST" style="display:flex;gap:10px;align-items:end;margin:14px 0;flex-wrap:wrap">
                    <input type="hidden" name="action" value="add_page">
                    <input type="hidden" name="chapter_id" value="<?= $ch['id'] ?>">
                    <input type="hidden" name="comic_id" value="<?= $selectedComicId ?>">
                    <div class="form-group" style="margin-bottom:0;width:80px">
                        <label style="font-size:0.75rem">No. Halaman</label>
                        <input type="number" name="page_number" class="form-input" value="<?= count($pages) + 1 ?>" min="1" required style="font-size:0.85rem">
                    </div>
                    <div class="form-group" style="margin-bottom:0;flex:1;min-width:200px">
                        <label style="font-size:0.75rem">URL Gambar</label>
                        <input type="url" name="image_url" class="form-input" required placeholder="https://..." style="font-size:0.85rem">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm" style="font-size:0.8rem">+ Halaman</button>
                </form>

                <?php if (!empty($pages)): ?>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:10px;margin-top:10px">
                    <?php foreach ($pages as $pg): ?>
                    <div style="position:relative;border-radius:8px;overflow:hidden;border:1px solid var(--border)">
                        <img src="<?= e($pg['image_url']) ?>" alt="P<?= $pg['page_number'] ?>" style="width:100%;height:160px;object-fit:cover;display:block">
                        <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 8px;background:var(--bg-secondary)">
                            <small>P.<?= $pg['page_number'] ?></small>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Hapus halaman ini?')">
                                <input type="hidden" name="action" value="delete_page">
                                <input type="hidden" name="page_id" value="<?= $pg['id'] ?>">
                                <input type="hidden" name="comic_id" value="<?= $selectedComicId ?>">
                                <button type="submit" style="background:none;border:none;color:#ff4136;cursor:pointer;font-size:0.8rem">✕</button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php endif; ?>

<style>
.chapter-pages.active { display: block !important; }
</style>

<?php require_once 'footer.php'; ?>
