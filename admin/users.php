<?php
/**
 * Admin: Users Management - KomikStation
 */
$pageTitle = 'Kelola Pengguna';
require_once 'header.php';

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_role') {
        $uid = intval($_POST['user_id']);
        $role = $_POST['role'] === 'admin' ? 'admin' : 'user';
        
        // Don't allow admin to demote themselves
        if ($uid == $adminUser['id'] && $role !== 'admin') {
            $msg = 'Anda tidak bisa mengubah role Anda sendiri!';
            $msgType = 'error';
        } else {
            query("UPDATE users SET role=? WHERE id=?", [$role, $uid]);
            $msg = "Role pengguna berhasil diubah menjadi $role!";
            $msgType = 'success';
        }
    }

    if ($action === 'delete_user') {
        $uid = intval($_POST['user_id']);
        if ($uid == $adminUser['id']) {
            $msg = 'Anda tidak bisa menghapus akun sendiri!';
            $msgType = 'error';
        } else {
            $user = fetchOne("SELECT username FROM users WHERE id=?", [$uid]);
            if ($user) {
                query("DELETE FROM users WHERE id=?", [$uid]);
                $msg = "Pengguna '{$user['username']}' berhasil dihapus!";
                $msgType = 'success';
            }
        }
    }

    if ($action === 'reset_password') {
        $uid = intval($_POST['user_id']);
        $newPass = $_POST['new_password'] ?? '';
        if (strlen($newPass) < 4) {
            $msg = 'Password minimal 4 karakter!';
            $msgType = 'error';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            query("UPDATE users SET password_hash=? WHERE id=?", [$hash, $uid]);
            $msg = "Password berhasil direset!";
            $msgType = 'success';
        }
    }
}

// Fetch users with stats
$users = fetchAll("
    SELECT u.*, 
        COUNT(DISTINCT c.id) as comment_count,
        COUNT(DISTINCT r.id) as rating_count,
        COUNT(DISTINCT b.id) as bookmark_count
    FROM users u
    LEFT JOIN comments c ON u.id = c.user_id
    LEFT JOIN ratings r ON u.id = r.user_id
    LEFT JOIN bookmarks b ON u.id = b.user_id
    GROUP BY u.id
    ORDER BY u.created_at ASC
");
?>

<div class="admin-header">
    <h1>Kelola Pengguna</h1>
</div>

<?php if ($msg): ?>
    <div class="alert" style="margin-bottom:20px;padding:12px 18px;border-radius:8px;background:<?= $msgType === 'success' ? 'rgba(0,255,136,0.1)' : 'rgba(255,65,54,0.1)' ?>;color:<?= $msgType === 'success' ? '#00ff88' : '#ff4136' ?>;border:1px solid <?= $msgType === 'success' ? 'rgba(0,255,136,0.2)' : 'rgba(255,65,54,0.2)' ?>">
        <?= e($msg) ?>
    </div>
<?php endif; ?>

<div class="admin-card">
    <div class="admin-card-header">
        <h2>Daftar Pengguna (<?= count($users) ?>)</h2>
    </div>
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Pengguna</th>
                <th>Email</th>
                <th>Role</th>
                <th>Komentar</th>
                <th>Rating</th>
                <th>Bookmark</th>
                <th>Bergabung</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:10px">
                        <div style="width:34px;height:34px;border-radius:50%;background:var(--gradient-primary);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.85rem;flex-shrink:0">
                            <?= strtoupper(substr($u['username'], 0, 1)) ?>
                        </div>
                        <strong><?= e($u['username']) ?></strong>
                    </div>
                </td>
                <td style="color:var(--text-muted)"><?= e($u['email']) ?></td>
                <td>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="update_role">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <select name="role" class="form-input" style="width:auto;padding:4px 10px;font-size:0.8rem" onchange="this.form.submit()" <?= $u['id'] == $adminUser['id'] ? 'disabled' : '' ?>>
                            <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>User</option>
                            <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </form>
                </td>
                <td><?= $u['comment_count'] ?></td>
                <td><?= $u['rating_count'] ?></td>
                <td><?= $u['bookmark_count'] ?></td>
                <td style="white-space:nowrap;color:var(--text-muted);font-size:0.82rem"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <div class="action-btns">
                        <button class="btn-icon" title="Reset Password" onclick="resetPassword(<?= $u['id'] ?>, '<?= e($u['username']) ?>')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </button>
                        <?php if ($u['id'] != $adminUser['id']): ?>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Hapus pengguna <?= e($u['username']) ?>?')">
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn-icon danger" title="Hapus">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Reset Password Modal -->
<div class="admin-modal-overlay" id="pw-modal">
    <div class="admin-modal" style="max-width:400px">
        <div class="admin-modal-header">
            <h2>Reset Password</h2>
            <button class="admin-modal-close" onclick="document.getElementById('pw-modal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <div class="admin-modal-body">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="pw-user-id">
                <p style="margin-bottom:14px;color:var(--text-muted)">Reset password untuk: <strong id="pw-username" style="color:var(--text-primary)"></strong></p>
                <div class="form-group" style="margin-bottom:0">
                    <label>Password Baru</label>
                    <input type="text" name="new_password" class="form-input" required placeholder="Masukkan password baru" minlength="4">
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('pw-modal').classList.remove('active')">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<script>
function resetPassword(userId, username) {
    document.getElementById('pw-user-id').value = userId;
    document.getElementById('pw-username').textContent = username;
    document.getElementById('pw-modal').classList.add('active');
}

document.getElementById('pw-modal').addEventListener('click', (e) => {
    if (e.target === e.currentTarget) e.target.classList.remove('active');
});
</script>

<?php require_once 'footer.php'; ?>
