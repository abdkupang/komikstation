<?php
/**
 * API: Comment - KomikStation
 * POST: { comic_id, chapter_id?, body } → insert comment
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Login diperlukan untuk berkomentar']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$comicId = intval($input['comic_id'] ?? 0);
$chapterId = !empty($input['chapter_id']) ? intval($input['chapter_id']) : null;
$body = trim($input['body'] ?? '');

if ($comicId <= 0 || !$body) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

if (strlen($body) > 2000) {
    echo json_encode(['success' => false, 'message' => 'Komentar terlalu panjang (max 2000 karakter)']);
    exit;
}

$userId = $_SESSION['user_id'];
$user = currentUser();

// Insert comment
if ($chapterId) {
    query("INSERT INTO comments (user_id, comic_id, chapter_id, body) VALUES (?, ?, ?, ?)", [$userId, $comicId, $chapterId, $body]);
} else {
    query("INSERT INTO comments (user_id, comic_id, body) VALUES (?, ?, ?)", [$userId, $comicId, $body]);
}

echo json_encode([
    'success' => true,
    'comment' => [
        'username' => $user['username'],
        'avatar' => strtoupper(substr($user['username'], 0, 1)),
        'body' => $body,
        'time' => 'Baru saja'
    ]
]);
