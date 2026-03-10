<?php
/**
 * Admin Header Template
 * Includes sidebar navigation and starts main content area
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Admin check before any output
if (!isLoggedIn() || !isAdmin()) {
    header('Location: ' . baseUrl('login.php'));
    exit;
}

$adminUser = currentUser();
$adminPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?>Admin KomikStation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= baseUrl('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= baseUrl('assets/css/admin.css') ?>">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar" id="admin-sidebar">
            <div class="admin-sidebar-header">
                <a href="<?= baseUrl('admin/') ?>" style="text-decoration:none">
                    <span class="logo-text">Komik<span class="logo-accent">Station</span></span>
                    <small>Admin Panel</small>
                </a>
            </div>
            <nav class="admin-nav">
                <div class="admin-nav-label">Menu Utama</div>
                <a href="<?= baseUrl('admin/index.php') ?>" class="admin-nav-link <?= $adminPage === 'index' ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    Dashboard
                </a>
                <a href="<?= baseUrl('admin/comics.php') ?>" class="admin-nav-link <?= $adminPage === 'comics' ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    Komik
                </a>
                <a href="<?= baseUrl('admin/chapters.php') ?>" class="admin-nav-link <?= $adminPage === 'chapters' ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    Chapter
                </a>

                <div class="admin-nav-label" style="margin-top: 12px">Manajemen</div>
                <a href="<?= baseUrl('admin/users.php') ?>" class="admin-nav-link <?= $adminPage === 'users' ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Pengguna
                </a>
            </nav>
            <div class="admin-sidebar-footer">
                <a href="<?= baseUrl() ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                    Kembali ke Website
                </a>
            </div>
        </aside>

        <!-- Mobile toggle -->
        <button class="admin-mobile-toggle" onclick="document.getElementById('admin-sidebar').classList.toggle('open')">☰</button>

        <!-- Main Content -->
        <main class="admin-main">
