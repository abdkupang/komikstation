<?php
/**
 * Login Page - KomikStation
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Already logged in — redirect before any output
if (isLoggedIn()) {
    header('Location: ' . baseUrl());
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $error = 'Semua field harus diisi.';
    } else {
        $user = fetchOne("SELECT * FROM users WHERE username = ? OR email = ?", [$username, $username]);
        if ($user && password_verify($password, $user['password_hash'])) {
            loginUser($user);
            $redirect = $_GET['redirect'] ?? baseUrl();
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}

// Only include header (which outputs HTML) after all redirects
$pageTitle = 'Login';
require_once 'includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Selamat Datang! 👋</h1>
            <p>Masuk ke akun KomikStation kamu</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username atau Email</label>
                <input type="text" id="username" name="username" class="form-input" placeholder="Masukkan username atau email" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center">
                Masuk
            </button>
        </form>

        <div class="auth-footer">
            Belum punya akun? <a href="<?= baseUrl('register.php') ?>">Daftar sekarang</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
