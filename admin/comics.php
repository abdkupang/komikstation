<?php
/**
 * Admin: Comics Management - KomikStation
 */
$pageTitle = 'Kelola Komik';
require_once 'header.php';

// Handle actions
$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title));
        $description = trim($_POST['description'] ?? '');
        $cover_image = trim($_POST['cover_image'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $artist = trim($_POST['artist'] ?? '');
        $status = $_POST['status'] ?? 'ongoing';
        $origin = $_POST['origin'] ?? 'manga';
        $published_year = intval($_POST['published_year'] ?? date('Y'));

        if (!$title) {
            $msg = 'Judul komik harus diisi.';
            $msgType = 'error';
        } else {
            if ($action === 'create') {
                insertAndGetId("INSERT INTO comics (title, slug, description, cover_image, author, artist, status, origin, published_year) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$title, $slug, $description, $cover_image ?: null, $author, $artist, $status, $origin, $published_year]);
                $msg = "Komik '{$title}' berhasil ditambahkan!";
                $msgType = 'success';
            } else {
                $id = intval($_POST['comic_id']);
                query("UPDATE comics SET title=?, slug=?, description=?, cover_image=?, author=?, artist=?, status=?, origin=?, published_year=? WHERE id=?",
                    [$title, $slug, $description, $cover_image ?: null, $author, $artist, $status, $origin, $published_year, $id]);
                $msg = "Komik '{$title}' berhasil diperbarui!";
                $msgType = 'success';
            }
        }
    }

    if ($action === 'delete') {
        $id = intval($_POST['comic_id']);
        $comic = fetchOne("SELECT title FROM comics WHERE id=?", [$id]);
        if ($comic) {
            query("DELETE FROM comics WHERE id=?", [$id]);
            $msg = "Komik '{$comic['title']}' berhasil dihapus!";
            $msgType = 'success';
        }
    }

    // Handle genre assignment
    if ($action === 'update' || $action === 'create') {
        $comicId = $action === 'create' 
            ? fetchOne("SELECT id FROM comics WHERE slug=?", [$slug])['id'] ?? 0
            : intval($_POST['comic_id']);
        
        if ($comicId && !empty($_POST['genres'])) {
            query("DELETE FROM comic_genre WHERE comic_id=?", [$comicId]);
            foreach ($_POST['genres'] as $gid) {
                query("INSERT INTO comic_genre (comic_id, genre_id) VALUES (?, ?)", [$comicId, intval($gid)]);
            }
        }
    }
}

// Fetch comics with stats
$comics = fetchAll("
    SELECT c.*, 
        COUNT(DISTINCT ch.id) as chapter_count,
        COALESCE(AVG(r.score), 0) as avg_rating
    FROM comics c
    LEFT JOIN chapters ch ON c.id = ch.comic_id
    LEFT JOIN ratings r ON c.id = r.comic_id
    GROUP BY c.id
    ORDER BY c.created_at DESC
");

$allGenres = fetchAll("SELECT * FROM genres ORDER BY name");

function getComicGenreIds(int $comicId): array {
    $genres = fetchAll("SELECT genre_id FROM comic_genre WHERE comic_id = ?", [$comicId]);
    return array_column($genres, 'genre_id');
}
?>

<div class="admin-header">
    <h1>Kelola Komik</h1>
    <div class="admin-header-actions">
        <button class="btn btn-primary btn-sm" onclick="openModal('create')">+ Tambah Komik</button>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>" style="margin-bottom:20px;padding:12px 18px;border-radius:8px;background:<?= $msgType === 'success' ? 'rgba(0,255,136,0.1)' : 'rgba(255,65,54,0.1)' ?>;color:<?= $msgType === 'success' ? '#00ff88' : '#ff4136' ?>;border:1px solid <?= $msgType === 'success' ? 'rgba(0,255,136,0.2)' : 'rgba(255,65,54,0.2)' ?>">
        <?= e($msg) ?>
    </div>
<?php endif; ?>

<div class="admin-card">
    <div class="admin-card-header">
        <h2>Daftar Komik (<?= count($comics) ?>)</h2>
    </div>
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Komik</th>
                <th>Origin</th>
                <th>Status</th>
                <th>Chapter</th>
                <th>Views</th>
                <th>Rating</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($comics as $c): ?>
            <tr>
                <td><?= $c['id'] ?></td>
                <td>
                    <div class="comic-cell">
                        <img class="comic-thumb" src="<?= e($c['cover_image'] ?: 'https://placehold.co/42x56/1a1a2e/00f0ff?text=?') ?>" alt="">
                        <div>
                            <div class="comic-title"><?= e($c['title']) ?></div>
                            <div class="comic-slug"><?= e($c['author']) ?></div>
                        </div>
                    </div>
                </td>
                <td><span class="badge badge-origin"><?= strtoupper(e($c['origin'])) ?></span></td>
                <td><span class="badge-status badge-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span></td>
                <td><?= $c['chapter_count'] ?></td>
                <td><?= number_format($c['view_count']) ?></td>
                <td>⭐ <?= number_format($c['avg_rating'], 1) ?></td>
                <td>
                    <div class="action-btns">
                        <button class="btn-icon" title="Edit" onclick='editComic(<?= json_encode($c) ?>, <?= json_encode(getComicGenreIds($c["id"])) ?>)'>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </button>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Hapus komik ini?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="comic_id" value="<?= $c['id'] ?>">
                            <button type="submit" class="btn-icon danger" title="Hapus">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal -->
<div class="admin-modal-overlay" id="comic-modal">
    <div class="admin-modal">
        <div class="admin-modal-header">
            <h2 id="modal-title">Tambah Komik</h2>
            <button class="admin-modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST" id="comic-form">
            <div class="admin-modal-body">
                <input type="hidden" name="action" id="form-action" value="create">
                <input type="hidden" name="comic_id" id="form-comic-id" value="">

                <div class="form-group">
                    <label>Judul Komik *</label>
                    <input type="text" name="title" id="f-title" class="form-input" required placeholder="Masukkan judul komik">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Slug (otomatis jika kosong)</label>
                        <input type="text" name="slug" id="f-slug" class="form-input" placeholder="judul-komik">
                    </div>
                    <div class="form-group">
                        <label>Tahun Terbit</label>
                        <input type="number" name="published_year" id="f-year" class="form-input" value="<?= date('Y') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Cover Image URL</label>
                    <input type="url" name="cover_image" id="f-cover" class="form-input" placeholder="https://...">
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" id="f-desc" class="form-input" rows="3" placeholder="Sinopsis komik..."></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Author</label>
                        <input type="text" name="author" id="f-author" class="form-input" placeholder="Nama author">
                    </div>
                    <div class="form-group">
                        <label>Artist</label>
                        <input type="text" name="artist" id="f-artist" class="form-input" placeholder="Nama artist">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Origin</label>
                        <select name="origin" id="f-origin" class="form-input">
                            <option value="manga">Manga</option>
                            <option value="manhwa">Manhwa</option>
                            <option value="manhua">Manhua</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="f-status" class="form-input">
                            <option value="ongoing">Ongoing</option>
                            <option value="completed">Completed</option>
                            <option value="hiatus">Hiatus</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Genre</label>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:4px">
                        <?php foreach ($allGenres as $g): ?>
                        <label style="display:flex;align-items:center;gap:4px;padding:4px 10px;border-radius:6px;border:1px solid var(--border);font-size:0.82rem;cursor:pointer">
                            <input type="checkbox" name="genres[]" value="<?= $g['id'] ?>" class="genre-check">
                            <?= e($g['name']) ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn btn-outline btn-sm" onclick="closeModal()">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm" id="submit-btn">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(mode) {
    document.getElementById('comic-modal').classList.add('active');
    document.getElementById('form-action').value = mode;
    document.getElementById('modal-title').textContent = mode === 'create' ? 'Tambah Komik' : 'Edit Komik';
    if (mode === 'create') {
        document.getElementById('comic-form').reset();
        document.getElementById('f-year').value = new Date().getFullYear();
    }
}

function closeModal() {
    document.getElementById('comic-modal').classList.remove('active');
}

function editComic(comic, genreIds) {
    openModal('update');
    document.getElementById('form-comic-id').value = comic.id;
    document.getElementById('f-title').value = comic.title;
    document.getElementById('f-slug').value = comic.slug;
    document.getElementById('f-desc').value = comic.description || '';
    document.getElementById('f-cover').value = comic.cover_image || '';
    document.getElementById('f-author').value = comic.author || '';
    document.getElementById('f-artist').value = comic.artist || '';
    document.getElementById('f-origin').value = comic.origin;
    document.getElementById('f-status').value = comic.status;
    document.getElementById('f-year').value = comic.published_year || '';
    
    // Set genre checkboxes
    document.querySelectorAll('.genre-check').forEach(cb => {
        cb.checked = genreIds.includes(parseInt(cb.value));
    });
}

// Close modal on overlay click
document.getElementById('comic-modal').addEventListener('click', (e) => {
    if (e.target === e.currentTarget) closeModal();
});
</script>

<?php require_once 'footer.php'; ?>
