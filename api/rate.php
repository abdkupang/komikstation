<?php
/**
 * API: Rate Comic - KomikStation
 * POST: { comic_id, score } → upsert rating, returns new average
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Login diperlukan untuk memberi rating']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$comicId = intval($input['comic_id'] ?? 0);
$score = intval($input['score'] ?? 0);

if ($comicId <= 0 || $score < 1 || $score > 5) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

// Check comic exists
$comic = fetchOne("SELECT id FROM comics WHERE id = ?", [$comicId]);
if (!$comic) {
    echo json_encode(['success' => false, 'message' => 'Komik tidak ditemukan']);
    exit;
}

$userId = $_SESSION['user_id'];

// Upsert rating
$existing = fetchOne("SELECT id FROM ratings WHERE user_id = ? AND comic_id = ?", [$userId, $comicId]);
if ($existing) {
    query("UPDATE ratings SET score = ? WHERE id = ?", [$score, $existing['id']]);
} else {
    query("INSERT INTO ratings (user_id, comic_id, score) VALUES (?, ?, ?)", [$userId, $comicId, $score]);
}

// Get new average
$avg = fetchOne("SELECT AVG(score) as avg, COUNT(*) as count FROM ratings WHERE comic_id = ?", [$comicId]);

echo json_encode([
    'success' => true,
    'avg' => round($avg['avg'], 1),
    'count' => $avg['count'],
    'score' => $score
]);
