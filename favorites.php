<?php
// ============================================================
//  Favorites Page — MySQL-backed saved profiles
// ============================================================
require_once 'includes/config.php';
require_once 'includes/db.php';

$pdo       = getDB();
$favorites = [];
$dbError   = '';

if (!$pdo) {
    $dbError = 'Database connection unavailable. Please configure MySQL in includes/config.php.';
} else {
    try {
        $stmt      = $pdo->query('SELECT * FROM favorites ORDER BY saved_at DESC');
        $favorites = $stmt->fetchAll();
    } catch (Exception $e) {
        $dbError = 'Could not load favorites: ' . $e->getMessage();
    }
}

$pageTitle  = 'Saved Favorites';
$activeMenu = 'favorites';
$user       = '';
require_once 'includes/header.php';
?>

<div class="d-flex">
  <?php require_once 'includes/sidebar.php'; ?>

  <main class="ga-main flex-grow-1">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
      <div>
        <h4 class="fw-800 mb-0"><i class="bi bi-heart-fill text-danger me-2"></i>Saved Favorites</h4>
        <div class="text-muted small">
          <?= count($favorites) ?> saved profile<?= count($favorites)!==1?'s':'' ?>
        </div>
      </div>
      <a href="index.php" class="btn btn-primary btn-sm">
        <i class="bi bi-search me-1"></i>Find More Profiles
      </a>
    </div>

    <!-- DB Error -->
    <?php if ($dbError): ?>
    <div class="ga-alert ga-alert-error mb-4">
      <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($dbError) ?>
      <div class="mt-2 small">
        <strong>Setup:</strong> Import <code>schema.sql</code> into your MySQL database, then update
        <code>includes/config.php</code> with your credentials.
      </div>
    </div>
    <?php endif; ?>

    <?php if (empty($favorites) && !$dbError): ?>
    <!-- Empty state -->
    <div class="ga-card text-center py-5">
      <div class="ga-empty">
        <i class="bi bi-heart d-block mb-3" style="font-size:4rem;opacity:.3"></i>
        <h5 class="fw-700">No Favorites Yet</h5>
        <p class="text-muted">Search for a GitHub user and click <strong>❤ Save Profile</strong> on their dashboard.</p>
        <a href="index.php" class="btn btn-primary mt-2 px-4">
          <i class="bi bi-search me-2"></i>Search GitHub Users
        </a>
      </div>
    </div>

    <?php else: ?>
    <!-- Favorites grid -->
    <div class="row g-4" id="favoritesGrid">
      <?php foreach ($favorites as $fav): ?>
      <div class="col-6 col-md-4 col-lg-3" id="fav-card-<?= htmlspecialchars($fav['github_username']) ?>">
        <div class="fav-card">
          <!-- Remove button -->
          <button class="fav-remove-btn"
                  onclick="removeFavorite('<?= htmlspecialchars($fav['github_username']) ?>', this)"
                  title="Remove from favorites">
            <i class="bi bi-x"></i>
          </button>

          <img src="<?= htmlspecialchars($fav['avatar_url']) ?>"
               alt="<?= htmlspecialchars($fav['github_username']) ?>"
               class="fav-avatar mb-3"
               onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fav['github_username']) ?>&size=64&background=6366f1&color=fff'">

          <div class="fw-700 mb-1"><?= htmlspecialchars($fav['display_name'] ?: $fav['github_username']) ?></div>
          <div class="text-muted small mb-2">@<?= htmlspecialchars($fav['github_username']) ?></div>

          <?php if ($fav['bio']): ?>
          <div class="text-muted mb-3" style="font-size:.8rem;line-height:1.4">
            <?= htmlspecialchars(mb_strimwidth($fav['bio'], 0, 70, '…')) ?>
          </div>
          <?php endif; ?>

          <!-- Mini stats -->
          <div class="d-flex justify-content-center gap-3 mb-3 flex-wrap" style="font-size:.8rem">
            <span title="Repositories"><i class="bi bi-folder2 me-1 text-primary-ga"></i><?= number_format($fav['public_repos']) ?></span>
            <span title="Followers"><i class="bi bi-people me-1 text-accent-ga"></i><?= number_format($fav['followers']) ?></span>
            <span title="Following"><i class="bi bi-person-plus me-1" style="color:var(--ga-green)"></i><?= number_format($fav['following']) ?></span>
          </div>

          <a href="dashboard.php?user=<?= urlencode($fav['github_username']) ?>"
             class="btn btn-outline-primary btn-sm w-100">
            <i class="bi bi-speedometer2 me-1"></i>Dashboard
          </a>

          <div class="text-muted mt-2" style="font-size:.72rem">
            Saved <?= date('d M Y', strtotime($fav['saved_at'])) ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Actions bar -->
    <?php if (!empty($favorites)): ?>
    <div class="mt-4 text-center">
      <button class="btn btn-outline-danger btn-sm" onclick="clearAllFavorites()">
        <i class="bi bi-trash me-1"></i>Clear All Favorites
      </button>
    </div>
    <?php endif; ?>
    <?php endif; ?>

  </main>
</div>

<script>
function removeFavorite(username, btn) {
  if (!confirm(`Remove @${username} from favorites?`)) return;

  fetch('api/favorites_api.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=remove&username=${encodeURIComponent(username)}`
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      const card = document.getElementById(`fav-card-${username}`);
      if (card) {
        card.style.transition = 'opacity .3s, transform .3s';
        card.style.opacity    = '0';
        card.style.transform  = 'scale(.9)';
        setTimeout(() => card.remove(), 300);
      }
      showToast(`💔 @${username} removed from favorites.`);
    } else {
      showToast('⚠️ ' + (data.error || 'Remove failed.'), 'warning');
    }
  })
  .catch(() => showToast('⚠️ Network error.', 'warning'));
}

function clearAllFavorites() {
  if (!confirm('Remove ALL favorites? This cannot be undone.')) return;
  const cards = document.querySelectorAll('[id^="fav-card-"]');
  let done = 0;
  cards.forEach(card => {
    const username = card.id.replace('fav-card-', '');
    fetch('api/favorites_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `action=remove&username=${encodeURIComponent(username)}`
    })
    .then(r => r.json())
    .then(() => {
      card.style.transition = 'opacity .3s';
      card.style.opacity    = '0';
      setTimeout(() => card.remove(), 300);
      done++;
      if (done === cards.length) {
        showToast('All favorites cleared.');
        setTimeout(() => location.reload(), 800);
      }
    });
  });
}
</script>

<?php require_once 'includes/footer.php'; ?>
