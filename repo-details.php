<?php
// ============================================================
//  Repository Details Page
// ============================================================
require_once 'includes/config.php';
require_once 'api/github.php';

$user    = trim($_GET['user'] ?? '');
$repoName= trim($_GET['repo'] ?? '');

if (!$user || !$repoName) { header('Location: index.php'); exit; }

$api          = new GitHubAPI();
$repoResult   = $api->getRepo($user, $repoName);

if ($repoResult['error'] || !$repoResult['data']) {
    header("Location: 404.php?type=repo&user=" . urlencode($user) . "&repo=" . urlencode($repoName));
    exit;
}
$repo = $repoResult['data'];

$langsResult  = $api->getLanguages($user, $repoName);
$contribResult= $api->getContributors($user, $repoName, 15);
$commitsResult= $api->getCommits($user, $repoName, 10);

$langs    = $langsResult['data'] ?? [];
$contribs = $contribResult['data'] ?? [];
$commits  = $commitsResult['data'] ?? [];

// Aggregate language sizes
$totalBytes = array_sum($langs);

$pageTitle  = $repo['name'] . ' — ' . $user;
$activeMenu = 'repos';
require_once 'includes/header.php';
?>

<div class="d-flex">
  <?php require_once 'includes/sidebar.php'; ?>

  <main class="ga-main flex-grow-1">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb" style="font-size:.85rem">
        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
        <li class="breadcrumb-item"><a href="dashboard.php?user=<?= urlencode($user) ?>" class="text-decoration-none"><?= htmlspecialchars($user) ?></a></li>
        <li class="breadcrumb-item"><a href="repositories.php?user=<?= urlencode($user) ?>" class="text-decoration-none">Repos</a></li>
        <li class="breadcrumb-item active"><?= htmlspecialchars($repoName) ?></li>
      </ol>
    </nav>

    <!-- Repo Header card -->
    <div class="ga-card mb-4" style="border-left: 4px solid var(--ga-primary);">
      <div class="ga-card-body">
        <div class="d-flex flex-wrap gap-3 align-items-start justify-content-between">
          <div>
            <h4 class="fw-800 mb-1 d-flex align-items-center gap-2">
              <i class="bi bi-folder2 text-primary-ga"></i>
              <a href="<?= htmlspecialchars($repo['html_url']) ?>" target="_blank" class="text-decoration-none">
                <?= htmlspecialchars($repo['full_name']) ?>
              </a>
            </h4>
            <?php if ($repo['description']): ?>
            <p class="text-muted mb-2"><?= htmlspecialchars($repo['description']) ?></p>
            <?php endif; ?>
            <div class="d-flex flex-wrap gap-2 mt-2">
              <?php foreach ($repo['topics'] ?? [] as $topic): ?>
              <span class="ga-badge ga-badge-primary"><?= htmlspecialchars($topic) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="d-flex gap-2 flex-shrink-0">
            <?php if ($repo['fork']): ?>
            <span class="ga-badge ga-badge-muted"><i class="bi bi-diagram-2 me-1"></i>Forked</span>
            <?php endif; ?>
            <?php if ($repo['archived']): ?>
            <span class="ga-badge ga-badge-yellow"><i class="bi bi-archive me-1"></i>Archived</span>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($repo['html_url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
              <i class="bi bi-box-arrow-up-right me-1"></i>Open on GitHub
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Stats Row -->
    <div class="row g-3 mb-4">
      <?php
      $repoStats = [
        ['icon'=>'bi-star-fill',             'color'=>'yellow', 'val'=>number_format($repo['stargazers_count']), 'label'=>'Stars'],
        ['icon'=>'bi-diagram-2-fill',        'color'=>'accent', 'val'=>number_format($repo['forks_count']),      'label'=>'Forks'],
        ['icon'=>'bi-exclamation-circle-fill','color'=>'red',   'val'=>number_format($repo['open_issues_count']),'label'=>'Open Issues'],
        ['icon'=>'bi-eye-fill',              'color'=>'primary','val'=>number_format($repo['watchers_count']),   'label'=>'Watchers'],
        ['icon'=>'bi-file-earmark-code',     'color'=>'green',  'val'=>$repo['language'] ?? '—',                'label'=>'Primary Lang'],
        ['icon'=>'bi-hdd',                   'color'=>'purple', 'val'=>round($repo['size']/1024, 1).' MB',      'label'=>'Repo Size'],
      ];
      foreach ($repoStats as $s):
      ?>
      <div class="col-6 col-md-4 col-lg-2">
        <div class="ga-stat-card text-center flex-column gap-1 py-3">
          <div class="ga-stat-icon <?= $s['color'] ?> mx-auto"><i class="bi <?= $s['icon'] ?>"></i></div>
          <div class="ga-stat-value" style="font-size:1.2rem"><?= $s['val'] ?></div>
          <div class="ga-stat-label"><?= $s['label'] ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="row g-4">

      <!-- Left column -->
      <div class="col-12 col-lg-8">

        <!-- Language breakdown -->
        <?php if ($langs): ?>
        <div class="ga-card mb-4">
          <div class="ga-card-header"><i class="bi bi-code-slash text-primary-ga"></i> Language Breakdown</div>
          <div class="ga-card-body">
            <!-- Progress bar segments -->
            <div class="d-flex rounded-3 overflow-hidden mb-3" style="height:14px">
              <?php
              $colors = ['#6366f1','#06b6d4','#10b981','#f59e0b','#8b5cf6','#ef4444','#f1e05a','#3178c6'];
              $ci = 0;
              foreach ($langs as $lang => $bytes):
                  $pct = $totalBytes > 0 ? round($bytes/$totalBytes*100, 1) : 0;
              ?>
              <div style="width:<?= $pct ?>%;background:<?= $colors[$ci%count($colors)] ?>" title="<?= $lang ?> (<?= $pct ?>%)"></div>
              <?php $ci++; endforeach; ?>
            </div>
            <!-- Legend -->
            <div class="d-flex flex-wrap gap-3 mb-4">
              <?php $ci=0; foreach ($langs as $lang => $bytes): $pct = $totalBytes>0?round($bytes/$totalBytes*100,1):0; ?>
              <span class="d-flex align-items-center gap-1" style="font-size:.85rem">
                <span style="width:10px;height:10px;border-radius:50%;background:<?= $colors[$ci%count($colors)] ?>;display:inline-block"></span>
                <?= htmlspecialchars($lang) ?> <span class="text-muted"><?= $pct ?>%</span>
              </span>
              <?php $ci++; endforeach; ?>
            </div>
            <!-- Chart -->
            <div class="chart-container-sm">
              <canvas id="repoLangChart"></canvas>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <!-- Recent Commits -->
        <?php if ($commits): ?>
        <div class="ga-card mb-4">
          <div class="ga-card-header"><i class="bi bi-clock-history text-accent-ga"></i> Recent Commits</div>
          <div class="ga-card-body p-0">
            <?php foreach ($commits as $commit): ?>
            <?php $c = $commit['commit']; $author = $commit['author'] ?? null; ?>
            <div class="d-flex align-items-start gap-3 p-3 border-bottom" style="border-color:var(--ga-border)!important">
              <?php if ($author): ?>
              <img src="<?= htmlspecialchars($author['avatar_url']) ?>" alt=""
                   class="rounded-circle flex-shrink-0" width="36" height="36">
              <?php else: ?>
              <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-circle bg-secondary text-white"
                   style="width:36px;height:36px;font-size:.8rem">
                <?= strtoupper(substr($c['author']['name']??'?',0,1)) ?>
              </div>
              <?php endif; ?>
              <div class="flex-grow-1 overflow-hidden">
                <a href="<?= htmlspecialchars($commit['html_url']) ?>" target="_blank"
                   class="text-decoration-none fw-600 d-block text-truncate" style="font-size:.9rem">
                  <?= htmlspecialchars(mb_strimwidth($c['message'], 0, 90, '…')) ?>
                </a>
                <div class="text-muted" style="font-size:.8rem">
                  <span class="fw-500"><?= htmlspecialchars($c['author']['name'] ?? 'Unknown') ?></span>
                  &middot;
                  <?= date('d M Y, H:i', strtotime($c['author']['date'] ?? '')) ?>
                </div>
              </div>
              <div class="flex-shrink-0">
                <code class="ga-badge ga-badge-muted" style="font-size:.72rem;font-family:var(--ga-mono)">
                  <?= substr($commit['sha'], 0, 7) ?>
                </code>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- README placeholder -->
        <div class="ga-card">
          <div class="ga-card-header"><i class="bi bi-file-text text-green"></i> README</div>
          <div class="ga-card-body">
            <div class="readme-box">
📄 README content can be rendered here.

To display the README, fetch:
  GET /repos/<?= htmlspecialchars($user) ?>/<?= htmlspecialchars($repoName) ?>/readme

Decode the base64 `content` field and render with a Markdown parser.
This requires a Markdown PHP library (e.g. Parsedown) or client-side rendering.

Repository: <?= htmlspecialchars($repo['html_url']) ?>

Default Branch: <?= htmlspecialchars($repo['default_branch'] ?? 'main') ?>

            </div>
          </div>
        </div>

      </div><!-- /left -->

      <!-- Right column -->
      <div class="col-12 col-lg-4">

        <!-- Repo Info -->
        <div class="ga-card mb-4">
          <div class="ga-card-header"><i class="bi bi-info-circle text-primary-ga"></i> Repository Info</div>
          <div class="ga-card-body">
            <table class="table table-sm mb-0" style="font-size:.875rem">
              <tbody>
                <tr><td class="text-muted">Default Branch</td><td class="fw-600"><?= htmlspecialchars($repo['default_branch'] ?? '—') ?></td></tr>
                <tr><td class="text-muted">Created</td><td><?= date('d M Y', strtotime($repo['created_at']??'')) ?></td></tr>
                <tr><td class="text-muted">Last Push</td><td><?= date('d M Y', strtotime($repo['pushed_at']??'')) ?></td></tr>
                <tr><td class="text-muted">License</td><td><?= htmlspecialchars($repo['license']['name'] ?? 'None') ?></td></tr>
                <tr><td class="text-muted">Visibility</td><td><?= $repo['private'] ? '<span class="ga-badge ga-badge-red">Private</span>' : '<span class="ga-badge ga-badge-green">Public</span>' ?></td></tr>
                <?php if ($repo['homepage']): ?>
                <tr><td class="text-muted">Homepage</td><td><a href="<?= htmlspecialchars($repo['homepage']) ?>" target="_blank">Visit</a></td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Contributors -->
        <?php if ($contribs): ?>
        <div class="ga-card">
          <div class="ga-card-header"><i class="bi bi-people text-accent-ga"></i> Top Contributors</div>
          <div class="ga-card-body d-flex flex-column gap-2">
            <?php foreach ($contribs as $c): ?>
            <a href="dashboard.php?user=<?= urlencode($c['login']) ?>" class="contributor-chip">
              <img src="<?= htmlspecialchars($c['avatar_url']) ?>" alt="<?= htmlspecialchars($c['login']) ?>">
              <span class="fw-600 flex-grow-1"><?= htmlspecialchars($c['login']) ?></span>
              <span class="ga-badge ga-badge-accent"><?= number_format($c['contributions']) ?> commits</span>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

      </div><!-- /right -->

    </div><!-- /row -->
  </main>
</div>

<script>
const repoLangs = <?= json_encode($langs) ?>;
document.addEventListener('DOMContentLoaded', () => {
  if (Object.keys(repoLangs).length) renderLangBarChart('repoLangChart', repoLangs);
});
</script>

<?php require_once 'includes/footer.php'; ?>
