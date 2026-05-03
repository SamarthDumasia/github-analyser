<?php
// ============================================================
//  Repositories Page — filter, sort, paginate
// ============================================================
require_once 'includes/config.php';
require_once 'api/github.php';

$user = trim($_GET['user'] ?? '');
if (!$user) { header('Location: index.php'); exit; }

$api        = new GitHubAPI();
$userResult = $api->getUser($user);
if ($userResult['error'] || !$userResult['data']) {
    header("Location: 404.php?type=user&user=" . urlencode($user));
    exit;
}
$u = $userResult['data'];

// Fetch all repos (page 1, max 100)
$reposResult = $api->getRepos($user, 100, 1);
$allRepos    = $reposResult['data'] ?? [];

// ── Filters & Sort ──────────────────────────────────────────
$filterLang  = $_GET['lang']  ?? '';
$filterFork  = $_GET['fork']  ?? '';   // 'yes' | 'no' | ''
$sortBy      = $_GET['sort']  ?? 'updated';  // stars | forks | updated | name
$search      = strtolower(trim($_GET['search'] ?? ''));
$viewMode    = $_GET['view']  ?? 'card';     // card | table

// Collect unique languages
$allLangs = array_unique(array_filter(array_column($allRepos, 'language')));
sort($allLangs);

// Apply filters
$filtered = array_filter($allRepos, function($repo) use ($filterLang, $filterFork, $search) {
    if ($filterLang && $repo['language'] !== $filterLang) return false;
    if ($filterFork === 'no'  && $repo['fork']) return false;
    if ($filterFork === 'yes' && !$repo['fork']) return false;
    if ($search && !str_contains(strtolower($repo['name']), $search) &&
                   !str_contains(strtolower($repo['description'] ?? ''), $search)) return false;
    return true;
});
$filtered = array_values($filtered);

// Sort
usort($filtered, function($a, $b) use ($sortBy) {
    return match($sortBy) {
        'stars'   => $b['stargazers_count'] - $a['stargazers_count'],
        'forks'   => $b['forks_count']      - $a['forks_count'],
        'name'    => strcmp($a['name'], $b['name']),
        default   => strcmp($b['updated_at'] ?? '', $a['updated_at'] ?? ''),
    };
});

// Pagination
$perPage  = REPOS_PER_PAGE;
$total    = count($filtered);
$pages    = max(1, (int)ceil($total / $perPage));
$curPage  = max(1, min($pages, (int)($_GET['page'] ?? 1)));
$offset   = ($curPage - 1) * $perPage;
$visible  = array_slice($filtered, $offset, $perPage);

// Build URL helper
function repoPageUrl(array $overrides = []): string {
    $params = array_merge([
        'user'   => $_GET['user']   ?? '',
        'lang'   => $_GET['lang']   ?? '',
        'fork'   => $_GET['fork']   ?? '',
        'sort'   => $_GET['sort']   ?? '',
        'search' => $_GET['search'] ?? '',
        'view'   => $_GET['view']   ?? '',
        'page'   => $_GET['page']   ?? 1,
    ], $overrides);
    return 'repositories.php?' . http_build_query(array_filter($params, fn($v) => $v !== ''));
}

$lang_badge_map = [
    'JavaScript'=>'#f1e05a','TypeScript'=>'#3178c6','Python'=>'#3572a5',
    'PHP'=>'#4f5d95','Java'=>'#b07219','Ruby'=>'#701516','Go'=>'#00add8',
    'C++'=>'#f34b7d','C'=>'#555555','Rust'=>'#dea584','Swift'=>'#f05138',
    'HTML'=>'#e34c26','CSS'=>'#563d7c','C#'=>'#178600','Shell'=>'#89e051',
];

$pageTitle  = 'Repositories — ' . $u['login'];
$activeMenu = 'repos';
require_once 'includes/header.php';
?>

<div class="d-flex">
  <?php require_once 'includes/sidebar.php'; ?>

  <main class="ga-main flex-grow-1">

    <!-- Page header -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
      <div>
        <h4 class="fw-800 mb-0">
          <img src="<?= htmlspecialchars($u['avatar_url']) ?>" alt="" class="rounded-circle me-2" width="32" height="32">
          <?= htmlspecialchars($u['login']) ?> / Repositories
        </h4>
        <div class="text-muted small"><?= $total ?> repositories found</div>
      </div>
      <!-- View mode toggle -->
      <div class="btn-group btn-group-sm">
        <a href="<?= repoPageUrl(['view'=>'card']) ?>"
           class="btn <?= $viewMode==='card' ? 'btn-primary' : 'btn-outline-secondary' ?>">
          <i class="bi bi-grid"></i>
        </a>
        <a href="<?= repoPageUrl(['view'=>'table']) ?>"
           class="btn <?= $viewMode==='table' ? 'btn-primary' : 'btn-outline-secondary' ?>">
          <i class="bi bi-list"></i>
        </a>
      </div>
    </div>

    <!-- Filter bar -->
    <form class="ga-filter-bar mb-4" method="GET" action="repositories.php">
      <input type="hidden" name="user" value="<?= htmlspecialchars($user) ?>">

      <input type="text" name="search" placeholder="Search repos…"
             value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" style="min-width:160px">

      <select name="lang">
        <option value="">All Languages</option>
        <?php foreach ($allLangs as $lang): ?>
        <option value="<?= htmlspecialchars($lang) ?>" <?= $filterLang===$lang ? 'selected':'' ?>>
          <?= htmlspecialchars($lang) ?>
        </option>
        <?php endforeach; ?>
      </select>

      <select name="fork">
        <option value="">All Types</option>
        <option value="no"  <?= $filterFork==='no'  ? 'selected':'' ?>>Original Only</option>
        <option value="yes" <?= $filterFork==='yes' ? 'selected':'' ?>>Forks Only</option>
      </select>

      <select name="sort">
        <option value="updated" <?= $sortBy==='updated' ? 'selected':'' ?>>Recently Updated</option>
        <option value="stars"   <?= $sortBy==='stars'   ? 'selected':'' ?>>Most Stars</option>
        <option value="forks"   <?= $sortBy==='forks'   ? 'selected':'' ?>>Most Forks</option>
        <option value="name"    <?= $sortBy==='name'    ? 'selected':'' ?>>Name (A–Z)</option>
      </select>

      <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
      <button type="submit" class="btn btn-primary btn-sm px-3">
        <i class="bi bi-filter me-1"></i>Apply
      </button>
      <a href="repositories.php?user=<?= urlencode($user) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
    </form>

    <?php if (empty($visible)): ?>
    <div class="ga-empty ga-card py-5">
      <i class="bi bi-folder-x d-block mb-3"></i>
      No repositories match your filters.
    </div>

    <?php elseif ($viewMode === 'table'): ?>
    <!-- TABLE VIEW -->
    <div class="ga-table ga-card mb-4">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>Repository</th>
            <th>Language</th>
            <th><i class="bi bi-star"></i> Stars</th>
            <th><i class="bi bi-diagram-2"></i> Forks</th>
            <th><i class="bi bi-exclamation-circle"></i> Issues</th>
            <th>Updated</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($visible as $repo): ?>
          <tr>
            <td>
              <a href="repo-details.php?user=<?= urlencode($user) ?>&repo=<?= urlencode($repo['name']) ?>"
                 class="fw-600 text-decoration-none text-primary-ga">
                <?= htmlspecialchars($repo['name']) ?>
              </a>
              <?php if ($repo['fork']): ?>
              <span class="ga-badge ga-badge-muted ms-1">fork</span>
              <?php endif; ?>
              <?php if ($repo['archived']): ?>
              <span class="ga-badge ga-badge-yellow ms-1">archived</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($repo['language']): ?>
              <span class="d-flex align-items-center gap-1" style="font-size:.85rem">
                <span class="lang-dot" style="background:<?= $lang_badge_map[$repo['language']] ?? '#888' ?>"></span>
                <?= htmlspecialchars($repo['language']) ?>
              </span>
              <?php else: ?>
              <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
            <td><?= number_format($repo['stargazers_count']) ?></td>
            <td><?= number_format($repo['forks_count']) ?></td>
            <td><?= number_format($repo['open_issues_count']) ?></td>
            <td class="text-muted" style="font-size:.82rem"><?= date('d M Y', strtotime($repo['updated_at'])) ?></td>
            <td>
              <a href="repo-details.php?user=<?= urlencode($user) ?>&repo=<?= urlencode($repo['name']) ?>"
                 class="btn btn-sm btn-outline-primary py-0">Details</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php else: ?>
    <!-- CARD VIEW -->
    <div class="row g-3 mb-4">
      <?php foreach ($visible as $repo): ?>
      <div class="col-12 col-md-6 col-xl-4">
        <a href="repo-details.php?user=<?= urlencode($user) ?>&repo=<?= urlencode($repo['name']) ?>"
           class="repo-card h-100">
          <div class="d-flex justify-content-between mb-2">
            <div class="repo-name"><?= htmlspecialchars($repo['name']) ?></div>
            <div class="d-flex gap-1 flex-shrink-0">
              <?php if ($repo['fork']):?>
              <span class="ga-badge ga-badge-muted" style="font-size:.68rem">fork</span>
              <?php endif; ?>
              <?php if ($repo['archived']): ?>
              <span class="ga-badge ga-badge-yellow" style="font-size:.68rem">archived</span>
              <?php endif; ?>
            </div>
          </div>
          <div class="repo-desc mb-3">
            <?= htmlspecialchars(mb_strimwidth($repo['description'] ?? 'No description.', 0, 90, '…')) ?>
          </div>
          <div class="repo-meta d-flex gap-3 flex-wrap mt-auto">
            <?php if ($repo['language']): ?>
            <span class="d-flex align-items-center gap-1">
              <span class="lang-dot" style="background:<?= $lang_badge_map[$repo['language']] ?? '#888' ?>"></span>
              <?= htmlspecialchars($repo['language']) ?>
            </span>
            <?php endif; ?>
            <span><i class="bi bi-star"></i> <?= number_format($repo['stargazers_count']) ?></span>
            <span><i class="bi bi-diagram-2"></i> <?= number_format($repo['forks_count']) ?></span>
            <span class="ms-auto text-muted" style="font-size:.78rem"><?= date('d M Y', strtotime($repo['updated_at'])) ?></span>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <nav aria-label="Repositories pagination">
      <ul class="pagination ga-pagination justify-content-center">
        <li class="page-item <?= $curPage<=1 ? 'disabled':'' ?>">
          <a class="page-link" href="<?= repoPageUrl(['page'=>$curPage-1]) ?>">
            <i class="bi bi-chevron-left"></i>
          </a>
        </li>
        <?php for ($p = max(1,$curPage-2); $p <= min($pages,$curPage+2); $p++): ?>
        <li class="page-item <?= $p===$curPage ? 'active':'' ?>">
          <a class="page-link" href="<?= repoPageUrl(['page'=>$p]) ?>"><?= $p ?></a>
        </li>
        <?php endfor; ?>
        <li class="page-item <?= $curPage>=$pages ? 'disabled':'' ?>">
          <a class="page-link" href="<?= repoPageUrl(['page'=>$curPage+1]) ?>">
            <i class="bi bi-chevron-right"></i>
          </a>
        </li>
      </ul>
      <div class="text-center text-muted small mt-2">
        Showing <?= $offset+1 ?>–<?= min($offset+$perPage,$total) ?> of <?= $total ?> repositories
      </div>
    </nav>
    <?php endif; ?>

  </main>
</div>

<?php require_once 'includes/footer.php'; ?>
