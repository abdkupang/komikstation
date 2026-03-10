<?php
/**
 * Authentication Helpers
 * KomikStation
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    if (isset($_SESSION['user_data'])) return $_SESSION['user_data'];
    
    require_once __DIR__ . '/../config/database.php';
    $user = fetchOne("SELECT id, username, email, avatar, role FROM users WHERE id = ?", [$_SESSION['user_id']]);
    if ($user) {
        $_SESSION['user_data'] = $user;
    }
    return $user;
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . baseUrl('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'])));
        exit;
    }
}

function isAdmin(): bool {
    $user = currentUser();
    return $user && $user['role'] === 'admin';
}

function loginUser(array $user): void {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_data'] = $user;
}

function logoutUser(): void {
    session_destroy();
    $_SESSION = [];
}
