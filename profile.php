<?php
/**
 * Profile Page - KomikStation
 * Includes bookmarks, activity, profile editing, and password change
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (!isLoggedIn()) {
    header('Location: ' . baseUrl('login.php'));
    exit;
}

$user = currentUser();
$tab = $_GET['tab'] ?? 'bookmarks';
$profileMsg = '';
$profileMsgType = '';
$passwordMsg = '';
$passwordMsgType = '';

// Handle profile update POST — before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'update_profile') {
        $newUsername = trim($_POST['username'] ?? '');
        $newEmail = trim($_POST['email'] ?? '');

        if (!$newUsername || !$newEmail) {
            $profileMsg = 'Username dan email harus diisi.';
            $profileMsgType = 'error';
        } elseif (strlen($newUsername) < 3 || strlen($newUsername) > 30) {
            $profileMsg = 'Username harus 3-30 karakter.';
            $profileMsgType = 'error';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $newUsername)) {
            $profileMsg = 'Username hanya boleh huruf, angka, dan underscore.';
            $profileMsgType = 'error';
        } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $profileMsg = 'Format email tidak valid.';
            $profileMsgType = 'error';
        } else {
            // Check uniqueness (excluding current user)
            $dup = fetchOne("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?", [$newUsername, $newEmail, $user['id']]);
            if ($dup) {
                $profileMsg = 'Username atau email sudah dipakai pengguna lain.';
                $profileMsgType = 'error';
            } else {
                query("UPDATE users SET username = ?, email = ? WHERE id = ?", [$newUsername, $newEmail, $user['id']]);
                // Refresh session data
                unset($_SESSION['user_data']);
                $user = fetchOne("SELECT id, username, email, avatar, role FROM users WHERE id = ?", [$user['id']]);
                $_SESSION['user_data'] = $user;
                $profileMsg = 'Profil berhasil diperbarui!';
                $profileMsgType = 'success';
            }
        }
        $tab = 'settings';
    }

    if ($formType === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        // Need full user record for password hash
        $fullUser = fetchOne("SELECT * FROM users WHERE id = ?", [$user['id']]);

        if (!$currentPass || !$newPass || !$confirmPass) {
            $passwordMsg = 'Semua field harus diisi.';
            $passwordMsgType = 'error';
        } elseif (!password_verify($currentPass, $fullUser['password_hash'])) {
            $passwordMsg = 'Password saat ini salah.';
            $passwordMsgType = 'error';
        } elseif (strlen($newPass) < 6) {
            $passwordMsg = 'Password baru minimal 6 karakter.';
            $passwordMsgType = 'error';
        } elseif ($newPass !== $confirmPass) {
            $passwordMsg = 'Konfirmasi password tidak cocok.';
            $passwordMsgType = 'error';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            query("UPDATE users SET password_hash = ? WHERE id = ?", [$hash, $user['id']]);
            $passwordMsg = 'Password berhasil diubah!';
            $passwordMsgType = 'success';
        }
        $tab = 'settings';
    }
}

// Bookmarks
$bookmarks = fetchAll("
    SELECT c.*, b.created_at as bookmarked_at 
    FROM bookmarks b 
    JOIN comics c ON b.comic_id = c.id 
    WHERE b.user_id = ? 
    ORDER BY b.created_at DESC
", [$user['id']]);

$totalComments = fetchOne("SELECT COUNT(*) as count FROM comments WHERE user_id = ?", [$user['id']])['count'];
$totalRatings = fetchOne("SELECT COUNT(*) as count FROM ratings WHERE user_id = ?", [$user['id']])['count'];
$totalBookmarks = count($bookmarks);

function getProfileRating(int $id): array {
    return fetchOne("SELECT COALESCE(AVG(score), 0) as avg FROM ratings WHERE comic_id = ?", [$id]);
}

$pageTitle = 'Profil';
require_once 'includes/header.php';
?>

<section class="container" style="padding: 20px">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="profile-avatar"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
        <div class="profile-info">
            <h1><?= e($user['username']) ?></h1>
            <p><?= e($user['email']) ?></p>
            <div class="profile-stats">
                <span class="profile-stat"><strong><?= $totalBookmarks ?></strong> Bookmark</span>
                <span class="profile-stat"><strong><?= $totalRatings ?></strong> Rating</span>
                <span class="profile-stat"><strong><?= $totalComments ?></strong> Komentar</span>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="detail-tabs">
        <button class="detail-tab <?= $tab === 'bookmarks' ? 'active' : '' ?>" data-tab="bookmarks-tab">📚 Bookmark (<?= $totalBookmarks ?>)</button>
        <button class="detail-tab <?= $tab === 'activity' ? 'active' : '' ?>" data-tab="activity-tab">📝 Aktivitas</button>
        <button class="detail-tab <?= $tab === 'settings' ? 'active' : '' ?>" data-tab="settings-tab">⚙️ Pengaturan</button>
    </div>

    <!-- Bookmarks Tab -->
    <div class="tab-content <?= $tab === 'bookmarks' ? 'active' : '' ?>" id="bookmarks-tab">
        <?php if (empty($bookmarks)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📚</div>
                <h3>Belum ada bookmark</h3>
                <p>Simpan komik favoritmu agar mudah ditemukan!</p>
                <a href="<?= baseUrl('browse.php') ?>" class="btn btn-primary">Browse Komik</a>
            </div>
        <?php else: ?>
            <div class="comic-grid">
                <?php foreach ($bookmarks as $comic):
                    $rating = getProfileRating($comic['id']);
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
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Activity Tab -->
    <div class="tab-content <?= $tab === 'activity' ? 'active' : '' ?>" id="activity-tab">
        <?php
        $recentComments = fetchAll("
            SELECT cm.*, c.title as comic_title, c.slug as comic_slug 
            FROM comments cm 
            JOIN comics c ON cm.comic_id = c.id 
            WHERE cm.user_id = ? 
            ORDER BY cm.created_at DESC 
            LIMIT 10
        ", [$user['id']]);
        ?>
        <?php if (empty($recentComments)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📝</div>
                <h3>Belum ada aktivitas</h3>
                <p>Mulai baca dan beri komentar di komik favoritmu!</p>
            </div>
        <?php else: ?>
            <div class="comment-list">
                <?php foreach ($recentComments as $c): ?>
                    <div class="comment-item">
                        <div class="comment-header">
                            <span class="comment-username">
                                <a href="<?= baseUrl('comic.php?slug=' . $c['comic_slug']) ?>" style="color:var(--accent-primary)"><?= e($c['comic_title']) ?></a>
                            </span>
                            <span class="comment-time"><?= timeAgo($c['created_at']) ?></span>
                        </div>
                        <div class="comment-body"><?= nl2br(e($c['body'])) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Settings Tab -->
    <div class="tab-content <?= $tab === 'settings' ? 'active' : '' ?>" id="settings-tab">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">
            <!-- Edit Profile -->
            <div style="background:var(--bg-secondary);border:1px solid var(--border);border-radius:12px;overflow:hidden">
                <div style="padding:18px 22px;border-bottom:1px solid var(--border)">
                    <h3 style="font-size:1.05rem;font-weight:600">📝 Ubah Detail Profil</h3>
                </div>
                <div style="padding:22px">
                    <?php if ($profileMsg): ?>
                        <div style="margin-bottom:16px;padding:10px 16px;border-radius:8px;font-size:0.9rem;
                            background:<?= $profileMsgType === 'success' ? 'rgba(0,255,136,0.1)' : 'rgba(255,65,54,0.1)' ?>;
                            color:<?= $profileMsgType === 'success' ? '#00ff88' : '#ff4136' ?>;
                            border:1px solid <?= $profileMsgType === 'success' ? 'rgba(0,255,136,0.2)' : 'rgba(255,65,54,0.2)' ?>">
                            <?= e($profileMsg) ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST" action="<?= baseUrl('profile.php?tab=settings') ?>">
                        <input type="hidden" name="form_type" value="update_profile">
                        <div class="form-group">
                            <label for="edit-username">Username</label>
                            <input type="text" id="edit-username" name="username" class="form-input" value="<?= e($user['username']) ?>" required minlength="3" maxlength="30">
                        </div>
                        <div class="form-group">
                            <label for="edit-email">Email</label>
                            <input type="email" id="edit-email" name="email" class="form-input" value="<?= e($user['email']) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Simpan Perubahan</button>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div style="background:var(--bg-secondary);border:1px solid var(--border);border-radius:12px;overflow:hidden">
                <div style="padding:18px 22px;border-bottom:1px solid var(--border)">
                    <h3 style="font-size:1.05rem;font-weight:600">🔒 Ubah Password</h3>
                </div>
                <div style="padding:22px">
                    <?php if ($passwordMsg): ?>
                        <div style="margin-bottom:16px;padding:10px 16px;border-radius:8px;font-size:0.9rem;
                            background:<?= $passwordMsgType === 'success' ? 'rgba(0,255,136,0.1)' : 'rgba(255,65,54,0.1)' ?>;
                            color:<?= $passwordMsgType === 'success' ? '#00ff88' : '#ff4136' ?>;
                            border:1px solid <?= $passwordMsgType === 'success' ? 'rgba(0,255,136,0.2)' : 'rgba(255,65,54,0.2)' ?>">
                            <?= e($passwordMsg) ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST" action="<?= baseUrl('profile.php?tab=settings') ?>">
                        <input type="hidden" name="form_type" value="change_password">
                        <div class="form-group">
                            <label for="current-password">Password Saat Ini</label>
                            <input type="password" id="current-password" name="current_password" class="form-input" required placeholder="Masukkan password saat ini">
                        </div>
                        <div class="form-group">
                            <label for="new-password">Password Baru</label>
                            <input type="password" id="new-password" name="new_password" class="form-input" required placeholder="Minimal 6 karakter" minlength="6">
                        </div>
                        <div class="form-group">
                            <label for="confirm-new-password">Konfirmasi Password Baru</label>
                            <input type="password" id="confirm-new-password" name="confirm_password" class="form-input" required placeholder="Ulangi password baru">
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Ubah Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
@media (max-width: 768px) {
    #settings-tab > div {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
