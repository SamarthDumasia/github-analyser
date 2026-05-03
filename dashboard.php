<?php
// ============================================================
//  Dashboard Page
// ============================================================
require_once 'includes/config.php';
require_once 'api/github.php';
require_once 'includes/db.php';

$user = trim($_GET['user'] ?? '');
if (!$user) {
    header('Location: index.php');
    exit;
}

$api        = new GitHubAPI();
$userResult = $api->getUser($user);
$reposResult= $api->getRepos($user);

if ($userResult['error'] || !$userResult['data']) {
    $errorMsg = $userResult['error'] ?? 'User not found.';
    header("Location: 404.php?type=user&user=" . urlencode($user) . "&error=" . urlencode($errorMsg));
    exit;
}

$u     = $userResult['data'];
$repos = $reposResult['data'] ?? [];
$langs = $api->aggregateLanguages($user);

// Calculate aggregated star count
$totalStars = array_sum(array_column($repos, 'stargazers_count'));
$totalForks = array_sum(array_column($repos, 'forks_count'));

// Check if favorited
$pdo       = getDB();
$isFav     = false;
if ($pdo) {
    $stmt  = $pdo->prepare('SELECT id FROM favorites WHERE github_username = :u');
    $stmt->execute([':u' => $u['login']]);
    $isFav = (bool)$stmt->fetch();
}

$pageTitle  = $u['name'] ?? $u['login'];
$activeMenu = 'dashboard';
require_once 'includes/header.php';
?>

<div class="d-flex">
  <?php require_once 'includes/sidebar.php'; ?>

  <main class="ga-main flex-grow-1">

    <!-- Page header -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
      <div>
        <h4 class="fw-800 mb-0">Dashboard</h4>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0" style="font-size:.82rem">
            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($u['login']) ?></li>
          </ol>
        </nav>
      </div>
      <div class="d-flex gap-2">
        <!-- Favorite toggle -->
        <button class="btn <?= $isFav ? 'btn-danger' : 'btn-outline-danger' ?> btn-sm"
                id="favBtn" data-fav="<?= $isFav ? 'true' : 'false' ?>"
                onclick="toggleFavorite('<?= htmlspecialchars($u['login']) ?>', this)">
          <i class="bi <?= $isFav ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
          <?= $isFav ? 'Saved' : 'Save Profile' ?>
        </button>
        <a href="<?= htmlspecialchars($u['html_url']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-box-arrow-up-right me-1"></i>GitHub
        </a>
      </div>
    </div>

    <div class="row g-4">

      <!-- ── Profile Card ──────────────────────────────── -->
      <div class="col-12 col-lg-4">
        <div class="profile-card mb-4 fade-in-up">
          <div class="d-flex align-items-start gap-3">
            <img src="<?= htmlspecialchars($u['avatar_url'] ?? '') ?>"
                 alt="<?= htmlspecialchars($u['login']) ?>"
                 class="profile-avatar" />
            <div class="flex-grow-1 overflow-hidden">
              <div class="profile-name"><?= htmlspecialchars($u['name'] ?? $u['login']) ?></div>
              <div class="profile-login">
                <i class="bi bi-at"></i><?= htmlspecialchars($u['login']) ?>
              </div>
              <?php if (!empty($u['bio'])): ?>
              <div class="profile-bio mt-2"><?= htmlspecialchars($u['bio']) ?></div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Meta info -->
          <div class="row g-2 mt-3">
            <?php if (!empty($u['location'])): ?>
            <div class="col-12"><small><i class="bi bi-geo-alt me-1 opacity-75"></i><?= htmlspecialchars($u['location']) ?></small></div>
            <?php endif; ?>
            <?php if (!empty($u['blog'])): ?>
            <div class="col-12"><small><i class="bi bi-link-45deg me-1 opacity-75"></i>
              <a href="<?= htmlspecialchars($u['blog']) ?>" target="_blank" class="text-white opacity-90"><?= htmlspecialchars($u['blog']) ?></a>
            </small></div>
            <?php endif; ?>
            <?php if (!empty($u['company'])): ?>
            <div class="col-12"><small><i class="bi bi-building me-1 opacity-75"></i><?= htmlspecialchars($u['company']) ?></small></div>
            <?php endif; ?>
            <?php if (!empty($u['created_at'])): ?>
            <div class="col-12"><small><i class="bi bi-calendar me-1 opacity-75"></i>Joined <?= date('M Y', strtotime($u['created_at'])) ?></small></div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Quick links -->
        <div class="ga-card ga-card-body">
          <div class="fw-600 mb-3 small text-muted text-uppercase" style="letter-spacing:.05em">Quick Navigate</div>
          <div class="d-flex flex-column gap-2">
            <a href="repositories.php?user=<?= urlencode($u['login']) ?>" class="sidebar-item">
              <i class="bi bi-folder2-open"></i><span>View All Repositories</span>
              <span class="ms-auto text-muted small"><?= number_format($u['public_repos'] ?? 0) ?></span>
            </a>
            <a href="activity.php?user=<?= urlencode($u['login']) ?>" class="sidebar-item">
              <i class="bi bi-activity"></i><span>Activity &amp; Insights</span>
            </a>
            <a href="compare.php?user1=<?= urlencode($u['login']) ?>" class="sidebar-item">
              <i class="bi bi-columns-gap"></i><span>Compare Profile</span>
            </a>
          </div>
        </div>
      </div>

      <!-- ── Stats + Charts ─────────────────────────────── -->
      <div class="col-12 col-lg-8">

        <!-- Stat row -->
        <div class="row g-3 mb-4">
          <?php
          $stats = [
            ['icon'=>'bi-folder2',     'color'=>'primary','val'=>number_format($u['public_repos']??0), 'label'=>'Public Repos'],
            ['icon'=>'bi-people-fill', 'color'=>'accent', 'val'=>number_format($u['followers']??0),    'label'=>'Followers'],
            ['icon'=>'bi-person-plus', 'color'=>'green',  'val'=>number_format($u['following']??0),    'label'=>'Following'],
            ['icon'=>'bi-star-fill',   'color'=>'yellow', 'val'=>number_format($totalStars),            'label'=>'Total Stars'],
            ['icon'=>'bi-diagram-2',   'color'=>'purple', 'val'=>number_format($totalForks),            'label'=>'Total Forks'],
            ['icon'=>'bi-file-code',   'color'=>'red',    'val'=>number_format($u['public_gists']??0), 'label'=>'Public Gists'],
          ];
          foreach ($stats as $i => $s):
          ?>
          <div class="col-6 col-md-4">
            <div class="ga-stat-card fade-in-up delay-<?= $i+1 ?>">
              <div class="ga-stat-icon <?= $s['color'] ?>"><i class="bi <?= $s['icon'] ?>"></i></div>
              <div>
                <div class="ga-stat-value"><?= $s['val'] ?></div>
                <div class="ga-stat-label"><?= $s['label'] ?></div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- Charts row -->
        <div class="row g-4">
          <!-- Language chart -->
          <div class="col-12 col-md-6">
            <div class="ga-card h-100">
              <div class="ga-card-header">
                <i class="bi bi-code-slash text-primary-ga"></i> Language Usage
              </div>
              <div class="ga-card-body">
                <?php if ($langs): ?>
                <div class="chart-container">
                  <canvas id="langChart"></canvas>
                </div>
                <?php else: ?>
                <div class="ga-empty"><i class="bi bi-code-slash"></i><br>No language data</div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Activity chart -->
          <div class="col-12 col-md-6">
            <div class="ga-card h-100">
              <div class="ga-card-header">
                <i class="bi bi-bar-chart text-accent-ga"></i> Repo Activity (by month)
              </div>
              <div class="ga-card-body">
                <?php if ($repos): ?>
                <div class="chart-container">
                  <canvas id="activityChart"></canvas>
                </div>
                <?php else: ?>
                <div class="ga-empty"><i class="bi bi-bar-chart"></i><br>No activity data</div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Top starred repos chart -->
          <?php if (!empty($repos)): ?>
          <div class="col-12">
            <div class="ga-card">
              <div class="ga-card-header">
                <i class="bi bi-star text-warning"></i> Most Starred Repositories
              </div>
              <div class="ga-card-body">
                <div class="chart-container-lg">
                  <canvas id="starsChart"></canvas>
                </div>
              </div>
            </div>
          </div>
          <?php endif; ?>
        </div>

      </div><!-- end col -->

    </div><!-- end row -->

    <!-- Recent Repos preview -->
    <?php if (!empty($repos)): ?>
    <div class="mt-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-700 mb-0"><i class="bi bi-folder2-open me-2 text-primary-ga"></i>Recent Repositories</h6>
        <a href="repositories.php?user=<?= urlencode($u['login']) ?>" class="btn btn-sm btn-outline-primary">
          View All <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>
      <div class="row g-3">
        <?php foreach(array_slice($repos, 0, 6) as $repo): ?>
        <div class="col-12 col-md-6 col-xl-4">
          <a href="repo-details.php?user=<?= urlencode($u['login']) ?>&repo=<?= urlencode($repo['name']) ?>"
             class="repo-card">
            <div class="repo-name mb-1">
              <i class="bi bi-lock me-1 opacity-50" style="display:<?= $repo['private'] ? 'inline':'none' ?>"></i>
              <?= htmlspecialchars($repo['name']) ?>
            </div>
            <div class="repo-desc mb-3"><?= htmlspecialchars(mb_strimwidth($repo['description'] ?? 'No description.', 0, 80, '…')) ?></div>
            <div class="repo-meta d-flex gap-3 flex-wrap">
              <?php
              $langColorMap = ['JavaScript'=>'#f1e05a','TypeScript'=>'#3178c6','Python'=>'#3572a5','PHP'=>'#4f5d95','Java'=>'#b07219','C++'=>'#f34b7d','C'=>'#555','Ruby'=>'#701516','Go'=>'#00add8','Rust'=>'#dea584','Swift'=>'#f05138','HTML'=>'#e34c26','CSS'=>'#563d7c','Shell'=>'#89e051','C#'=>'#178600'];
              if (!empty($repo['language'])): $dotColor = $langColorMap[$repo['language']] ?? '#888'; ?>
              <span class="d-flex align-items-center gap-1">
                <span class="lang-dot" style="background:<?= $dotColor ?>"></span>
                <?= htmlspecialchars($repo['language']) ?>
              </span>
              <?php endif; ?>
              <span><i class="bi bi-star"></i> <?= number_format($repo['stargazers_count']) ?></span>
              <span><i class="bi bi-diagram-2"></i> <?= number_format($repo['forks_count']) ?></span>
            </div>
          </a>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </main>
</div><!-- d-flex -->

<script>
// Initialize charts with PHP-generated data
const langs = <?= json_encode($langs) ?>;
const repos  = <?= json_encode(array_map(fn($r) => ['name'=>$r['name'],'stargazers_count'=>$r['stargazers_count'],'forks_count'=>$r['forks_count'],'updated_at'=>$r['updated_at']], $repos)) ?>;

document.addEventListener('DOMContentLoaded', () => {
  if (Object.keys(langs).length) renderLanguageChart('langChart', langs);
  if (repos.length)               renderActivityChart('activityChart', repos);
  if (repos.length)               renderStarsChart('starsChart', repos);
});
</script>

<?php require_once 'includes/footer.php'; ?>
