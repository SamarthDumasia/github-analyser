<?php
// ============================================================
//  Favorites AJAX API Endpoint
//  Accepts POST with action: add | remove | check | list
// ============================================================
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../api/github.php';

$pdo = getDB();

if (!$pdo) {
    echo json_encode(['success' => false, 'error' => 'Database unavailable']);
    exit;
}

$action   = $_POST['action'] ?? $_GET['action'] ?? '';
$username = trim($_POST['username'] ?? $_GET['username'] ?? '');

switch ($action) {

    // ---- ADD favorite ----------------------------------------
    case 'add':
        if (!$username) { echo json_encode(['success'=>false,'error'=>'Username required']); exit; }

        // Fetch fresh profile data
        $api    = new GitHubAPI();
        $result = $api->getUser($username);
        if ($result['error']) {
            echo json_encode(['success'=>false,'error'=>$result['error']]);
            exit;
        }
        $u = $result['data'];

        $stmt = $pdo->prepare('
            INSERT INTO favorites (github_username, avatar_url, display_name, bio, public_repos, followers, following)
            VALUES (:un, :av, :dn, :bio, :pr, :fl, :fw)
            ON DUPLICATE KEY UPDATE
                avatar_url   = VALUES(avatar_url),
                display_name = VALUES(display_name),
                bio          = VALUES(bio),
                public_repos = VALUES(public_repos),
                followers    = VALUES(followers),
                following    = VALUES(following),
                saved_at     = CURRENT_TIMESTAMP
        ');
        $stmt->execute([
            ':un'  => $u['login'],
            ':av'  => $u['avatar_url'] ?? '',
            ':dn'  => $u['name']       ?? $u['login'],
            ':bio' => $u['bio']        ?? '',
            ':pr'  => $u['public_repos'] ?? 0,
            ':fl'  => $u['followers']    ?? 0,
            ':fw'  => $u['following']    ?? 0,
        ]);
        echo json_encode(['success'=>true, 'message'=>'Added to favorites']);
        break;

    // ---- REMOVE favorite -------------------------------------
    case 'remove':
        if (!$username) { echo json_encode(['success'=>false,'error'=>'Username required']); exit; }
        $stmt = $pdo->prepare('DELETE FROM favorites WHERE github_username = :un');
        $stmt->execute([':un' => $username]);
        echo json_encode(['success'=>true, 'message'=>'Removed from favorites']);
        break;

    // ---- CHECK if favorited ----------------------------------
    case 'check':
        if (!$username) { echo json_encode(['success'=>false,'error'=>'Username required']); exit; }
        $stmt = $pdo->prepare('SELECT id FROM favorites WHERE github_username = :un');
        $stmt->execute([':un' => $username]);
        $row = $stmt->fetch();
        echo json_encode(['success'=>true, 'is_favorite'=> (bool)$row]);
        break;

    // ---- LIST all favorites ----------------------------------
    case 'list':
        $stmt = $pdo->query('SELECT * FROM favorites ORDER BY saved_at DESC');
        $rows = $stmt->fetchAll();
        echo json_encode(['success'=>true, 'favorites'=>$rows]);
        break;

    default:
        echo json_encode(['success'=>false,'error'=>'Invalid action']);
}
