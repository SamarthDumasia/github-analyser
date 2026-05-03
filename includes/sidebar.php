<?php
// ============================================================
//  Sidebar Navigation
// ============================================================
// Requires $user (GitHub username) and $activeMenu strings
// ============================================================
$user       = $user       ?? '';
$activeMenu = $activeMenu ?? '';

$navItems = [
    'dashboard'   => ['icon'=>'bi-speedometer2',   'label'=>'Dashboard',    'url'=>"dashboard.php?user=$user"],
    'repos'       => ['icon'=>'bi-folder2-open',   'label'=>'Repositories', 'url'=>"repositories.php?user=$user"],
    'activity'    => ['icon'=>'bi-activity',        'label'=>'Activity',     'url'=>"activity.php?user=$user"],
    'compare'     => ['icon'=>'bi-columns-gap',     'label'=>'Compare',      'url'=>"compare.php"],
    'favorites'   => ['icon'=>'bi-heart-fill',      'label'=>'Favorites',    'url'=>"favorites.php"],
];
?>

<!-- ===== SIDEBAR ===== -->
<aside class="ga-sidebar" id="sidebar">
  <!-- User mini-card at top -->
  <?php if (!empty($user)): ?>
  <div class="sidebar-user-card px-3 py-3 mb-2">
    <div class="d-flex align-items-center gap-2">
      <img id="sidebarAvatar" src="https://github.com/<?= htmlspecialchars($user) ?>.png?size=48"
           alt="<?= htmlspecialchars($user) ?>" class="rounded-circle sidebar-avatar"
           onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user) ?>&size=48&background=6366f1&color=fff'" />
      <div class="overflow-hidden">
        <div class="fw-semibold small text-truncate"><?= htmlspecialchars($user) ?></div>
        <div class="text-muted" style="font-size:.72rem">GitHub User</div>
      </div>
    </div>
  </div>
  <hr class="my-0 sidebar-divider" />
  <?php endif; ?>

  <!-- Nav links -->
  <nav class="sidebar-nav p-2 mt-1">
    <?php foreach ($navItems as $key => $item): ?>
    <a href="<?= BASE_URL ?>/<?= $item['url'] ?>"
       class="sidebar-item <?= $activeMenu===$key ? 'active' : '' ?>" id="nav-<?= $key ?>">
      <i class="bi <?= $item['icon'] ?>"></i>
      <span><?= $item['label'] ?></span>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="mt-auto p-3">
    <a href="<?= BASE_URL ?>/index.php" class="sidebar-item text-muted">
      <i class="bi bi-search"></i>
      <span>New Search</span>
    </a>
  </div>
</aside>
<!-- End Sidebar -->
