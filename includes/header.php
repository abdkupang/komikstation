<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
$currentUser = currentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="KomikStation - Baca komik manga, manhwa, dan manhua terbaru secara online gratis.">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?>KomikStation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= baseUrl('assets/css/style.css') ?>">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="<?= baseUrl() ?>" class="nav-logo">
                <span class="logo-icon">📖</span>
                <span class="logo-text">Komik<span class="logo-accent">Station</span></span>
            </a>

            <form class="search-bar" action="<?= baseUrl('search.php') ?>" method="GET">
                <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                <input type="text" name="q" placeholder="Cari komik..." value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>" autocomplete="off">
            </form>

            <div class="nav-links">
                <a href="<?= baseUrl() ?>" class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                    Home
                </a>
                <a href="<?= baseUrl('browse.php') ?>" class="nav-link <?= $currentPage === 'browse' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                    Browse
                </a>
                <div class="nav-dropdown">
                    <button class="nav-link dropdown-trigger">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                        Genre
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <div class="dropdown-menu genre-dropdown" id="genre-dropdown">
                        <?php
                        try {
                            $navGenres = fetchAll("SELECT name, slug FROM genres ORDER BY name LIMIT 20");
                            foreach ($navGenres as $g): ?>
                                <a href="<?= baseUrl('browse.php?genre=' . $g['slug']) ?>" class="dropdown-item"><?= e($g['name']) ?></a>
                            <?php endforeach;
                        } catch (Exception $e) {
                            // Database not yet set up
                        } ?>
                    </div>
                </div>
            </div>

            <div class="nav-actions">
                <?php if ($currentUser): ?>
                    <div class="nav-dropdown">
                        <button class="user-btn dropdown-trigger">
                            <div class="user-avatar"><?= strtoupper(substr($currentUser['username'], 0, 1)) ?></div>
                            <span class="user-name"><?= e($currentUser['username']) ?></span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="dropdown-menu user-dropdown">
                            <a href="<?= baseUrl('profile.php') ?>" class="dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Profil Saya
                            </a>
                            <a href="<?= baseUrl('profile.php?tab=bookmarks') ?>" class="dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                                Bookmark
                            </a>
                            <?php if (isAdmin()): ?>
                            <a href="<?= baseUrl('admin/') ?>" class="dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                Admin Panel
                            </a>
                            <?php endif; ?>
                            <div class="dropdown-divider"></div>
                            <a href="<?= baseUrl('logout.php') ?>" class="dropdown-item text-danger">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                Logout
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= baseUrl('login.php') ?>" class="btn btn-outline btn-sm">Login</a>
                    <a href="<?= baseUrl('register.php') ?>" class="btn btn-primary btn-sm">Daftar</a>
                <?php endif; ?>
            </div>

            <button class="hamburger" id="hamburger" aria-label="Toggle menu">
                <span></span><span></span><span></span>
            </button>
        </div>
    </nav>

    <!-- Mobile Sidebar -->
    <div class="mobile-overlay" id="mobile-overlay"></div>
    <aside class="mobile-sidebar" id="mobile-sidebar">
        <div class="sidebar-header">
            <span class="logo-text">Komik<span class="logo-accent">Station</span></span>
            <button class="sidebar-close" id="sidebar-close">&times;</button>
        </div>
        <div class="sidebar-body">
            <?php if ($currentUser): ?>
            <div class="sidebar-user">
                <div class="user-avatar"><?= strtoupper(substr($currentUser['username'], 0, 1)) ?></div>
                <span><?= e($currentUser['username']) ?></span>
            </div>
            <?php endif; ?>
            <a href="<?= baseUrl() ?>" class="sidebar-link">Home</a>
            <a href="<?= baseUrl('browse.php') ?>" class="sidebar-link">Browse</a>
            <a href="<?= baseUrl('browse.php?origin=manga') ?>" class="sidebar-link">Manga</a>
            <a href="<?= baseUrl('browse.php?origin=manhwa') ?>" class="sidebar-link">Manhwa</a>
            <a href="<?= baseUrl('browse.php?origin=manhua') ?>" class="sidebar-link">Manhua</a>
            <div class="sidebar-divider"></div>
            <?php if ($currentUser): ?>
                <a href="<?= baseUrl('profile.php') ?>" class="sidebar-link">Profil Saya</a>
                <a href="<?= baseUrl('profile.php?tab=bookmarks') ?>" class="sidebar-link">Bookmark</a>
                <a href="<?= baseUrl('logout.php') ?>" class="sidebar-link text-danger">Logout</a>
            <?php else: ?>
                <a href="<?= baseUrl('login.php') ?>" class="sidebar-link">Login</a>
                <a href="<?= baseUrl('register.php') ?>" class="sidebar-link">Daftar</a>
            <?php endif; ?>
        </div>
    </aside>

    <main class="main-content">
