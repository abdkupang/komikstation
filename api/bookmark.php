<?php
/**
 * API: Bookmark Toggle - KomikStation
 * POST: { comic_id } → toggle bookmark on/off
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Login diperlukan']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$comicId = intval($input['comic_id'] ?? 0);

if ($comicId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

$userId = $_SESSION['user_id'];

// Toggle
$existing = fetchOne("SELECT id FROM bookmarks WHERE user_id = ? AND comic_id = ?", [$userId, $comicId]);
if ($existing) {
    query("DELETE FROM bookmarks WHERE id = ?", [$existing['id']]);
    echo json_encode(['success' => true, 'bookmarked' => false]);
} else {
    query("INSERT INTO bookmarks (user_id, comic_id) VALUES (?, ?)", [$userId, $comicId]);
    echo json_encode(['success' => true, 'bookmarked' => true]);
}
