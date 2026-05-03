<?php
// ============================================================
//  Search Autocomplete Endpoint
//  GET /api/autocomplete.php?q=USERNAME
// ============================================================
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../api/github.php';
require_once __DIR__ . '/../includes/db.php';

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) {
    echo json_encode(['items' => []]);
    exit;
}

$api    = new GitHubAPI();
$result = $api->searchUsers($q, 8);

$items = [];
if (!$result['error'] && !empty($result['data']['items'])) {
    foreach ($result['data']['items'] as $u) {
        $items[] = [
            'login'      => $u['login'],
            'avatar_url' => $u['avatar_url'],
            'html_url'   => $u['html_url'],
        ];
    }
}

// Also save search to history if DB available
$pdo = getDB();
if ($pdo && !empty($items)) {
    try {
        $stmt = $pdo->prepare('INSERT INTO search_history (github_username) VALUES (:u)');
        $stmt->execute([':u' => $q]);
    } catch (Exception $e) { /* ignore */ }
}

echo json_encode(['items' => $items]);
