<?php
// ============================================================
//  Compare Profiles Page
// ============================================================
require_once 'includes/config.php';
require_once 'api/github.php';

$user1 = trim($_GET['user1'] ?? '');
$user2 = trim($_GET['user2'] ?? '');

$api    = new GitHubAPI();
$u1     = $u2     = null;
$langs1 = $langs2 = [];
$repos1 = $repos2 = [];
$error1 = $error2 = '';

if ($user1) {
    $r = $api->getUser($user1);
    if ($r['error']) { $error1 = $r['error']; } else { $u1 = $r['data']; }
    if ($u1) {
        $repos1 = $api->getRepos($user1)['data'] ?? [];
        $langs1 = $api->aggregateLanguages($user1);
    }
}
if ($user2) {
    $r = $api->getUser($user2);
    if ($r['error']) { $error2 = $r['error']; } else { $u2 = $r['data']; }
    if ($u2) {
        $repos2 = $api->getRepos($user2)['data'] ?? [];
        $langs2 = $api->aggregateLanguages($user2);
    }
}

// Build compare table rows
function compareStat(string $label, $v1, $v2, bool $higher=true): array {
    $win = '';
    if ($v1 !== null && $v2 !== null && $v1 !== $v2) {
        $win = ($higher ? ($v1 > $v2) : ($v1 < $v2)) ? 'user1' : 'user2';
    }
    return compact('label','v1','v2','win');
}
$cmpRows = [];
if ($u1 && $u2) {
    $stars1 = array_sum(array_column($repos1,'stargazers_count'));
    $stars2 = array_sum(array_column($repos2,'stargazers_count'));
    $forks1 = array_sum(array_column($repos1,'forks_count'));
    $forks2 = array_sum(array_column($repos2,'forks_count'));
    $cmpRows = [
        compareStat('Public Repos',   $u1['public_repos']??0, $u2['public_repos']??0),
        compareStat('Followers',      $u1['followers']??0,    $u2['followers']??0),
        compareStat('Following',      $u1['following']??0,    $u2['following']??0),
        compareStat('Total Stars',    $stars1,                $stars2),
        compareStat('Total Forks',    $forks1,                $forks2),
        compareStat('Public Gists',   $u1['public_gists']??0, $u2['public_gists']??0),
        compareStat('Languages Used', count($langs1),         count($langs2)),
    ];
    // Radar data
    $maxVal = fn($a,$b) => max($a,$b) ?: 1;
    $norm   = fn($v,$m) => round(min(100, $v/$m*100));
    $radarData1 = [
        $norm($u1['public_repos']??0, $maxVal($u1['public_repos']??0,$u2['public_repos']??0)),
        $norm($u1['followers']??0,    $maxVal($u1['followers']??0,   $u2['followers']??0)),
        $norm($u1['following']??0,    $maxVal($u1['following']??0,   $u2['following']??0)),
        $norm($u1['public_gists']??0, $maxVal($u1['public_gists']??0,$u2['public_gists']??0)),
        $norm(min($stars1,1000),      $maxVal(min($stars1,1000),     min($stars2,1000))),
    ];
    $radarData2 = [
        $norm($u2['public_repos']??0, $maxVal($u1['public_repos']??0,$u2['public_repos']??0)),
        $norm($u2['followers']??0,    $maxVal($u1['followers']??0,   $u2['followers']??0)),
        $norm($u2['following']??0,    $maxVal($u1['following']??0,   $u2['following']??0)),
        $norm($u2['public_gists']??0, $maxVal($u1['public_gists']??0,$u2['public_gists']??0)),
        $norm(min($stars2,1000),      $maxVal(min($stars1,1000),     min($stars2,1000))),
    ];
}

$pageTitle  = 'Compare Profiles';
$activeMenu = 'compare';
require_once 'includes/header.php';
?>

<div class="d-flex">
  <?php require_once 'includes/sidebar.php'; ?>

  <main class="ga-main flex-grow-1">

    <h4 class="fw-800 mb-1">Compare GitHub Profiles</h4>
    <p class="text-muted mb-4">Enter two GitHub usernames to see a side-by-side comparison.</p>

    <!-- Search form -->
    <div class="ga-card ga-card-body mb-5">
      <form method="GET" action="compare.php" class="row g-3 align-items-end">
        <div class="col-12 col-md-5 position-relative">
          <label class="form-label fw-600 small" for="user1SearchInput">
            <span class="ga-badge ga-badge-primary me-1">User 1</span> GitHub Username
          </label>
          <div class="input-group ga-nav-search" style="width:100%">
            <span class="input-group-text border-0 bg-transparent"><i class="bi bi-github text-muted"></i></span>
            <input type="text" class="form-control border-0" id="user1SearchInput"
                   name="user1" value="<?= htmlspecialchars($user1) ?>"
                   placeholder="e.g. torvalds" autocomplete="off" required>
            <div class="autocomplete-dropdown" id="user1Autocomplete"></div>
          </div>
        </div>
        <div class="col-12 col-md-1 text-center pb-2">
          <span class="fw-700 text-muted fs-5">VS</span>
        </div>
        <div class="col-12 col-md-5 position-relative">
          <label class="form-label fw-600 small" for="user2SearchInput">
            <span class="ga-badge ga-badge-accent me-1">User 2</span> GitHub Username
          </label>
          <div class="input-group ga-nav-search" style="width:100%">
            <span class="input-group-text border-0 bg-transparent"><i class="bi bi-github text-muted"></i></span>
            <input type="text" class="form-control border-0" id="user2SearchInput"
                   name="user2" value="<?= htmlspecialchars($user2) ?>"
                   placeholder="e.g. gaearon" autocomplete="off" required>
            <div class="autocomplete-dropdown" id="user2Autocomplete"></div>
          </div>
        </div>
        <div class="col-12 col-md-1">
          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-columns-gap"></i> Compare
          </button>
        </div>
      </form>
    </div>

    <?php if ($user1 || $user2): ?>

    <!-- Profile Cards -->
    <div class="row g-4 mb-4">
      <!-- User 1 -->
      <div class="col-12 col-md-6">
        <?php if ($error1 && $user1): ?>
        <div class="ga-alert ga-alert-error"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error1) ?></div>
        <?php elseif ($u1): ?>
        <div class="compare-card user1">
          <div class="d-flex align-items-start gap-3">
            <img src="<?= htmlspecialchars($u1['avatar_url']) ?>" alt="" class="profile-avatar" style="background:var(--ga-primary)">
            <div>
              <div class="fw-700 fs-5"><?= htmlspecialchars($u1['name'] ?? $u1['login']) ?></div>
              <div class="text-muted small">@<?= htmlspecialchars($u1['login']) ?></div>
              <?php if ($u1['bio']): ?><div class="text-muted small mt-1"><?= htmlspecialchars(mb_strimwidth($u1['bio'],0,80,'…')) ?></div><?php endif; ?>
            </div>
          </div>
          <a href="dashboard.php?user=<?= urlencode($u1['login']) ?>"
             class="btn btn-sm btn-outline-primary mt-3 w-100">
            <i class="bi bi-speedometer2 me-1"></i>View Dashboard
          </a>
        </div>
        <?php elseif ($user1): ?>
        <div class="compare-card"><div class="ga-empty py-3 text-muted"><i class="bi bi-person-x d-block mb-2"></i>User not found</div></div>
        <?php endif; ?>
      </div>

      <!-- User 2 -->
      <div class="col-12 col-md-6">
        <?php if ($error2 && $user2): ?>
        <div class="ga-alert ga-alert-error"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error2) ?></div>
        <?php elseif ($u2): ?>
        <div class="compare-card user2">
          <div class="d-flex align-items-start gap-3">
            <img src="<?= htmlspecialchars($u2['avatar_url']) ?>" alt="" class="profile-avatar" style="background:var(--ga-accent)">
            <div>
              <div class="fw-700 fs-5"><?= htmlspecialchars($u2['name'] ?? $u2['login']) ?></div>
              <div class="text-muted small">@<?= htmlspecialchars($u2['login']) ?></div>
              <?php if ($u2['bio']): ?><div class="text-muted small mt-1"><?= htmlspecialchars(mb_strimwidth($u2['bio'],0,80,'…')) ?></div><?php endif; ?>
            </div>
          </div>
          <a href="dashboard.php?user=<?= urlencode($u2['login']) ?>"
             class="btn btn-sm btn-outline-info mt-3 w-100">
            <i class="bi bi-speedometer2 me-1"></i>View Dashboard
          </a>
        </div>
        <?php elseif ($user2): ?>
        <div class="compare-card"><div class="ga-empty py-3 text-muted"><i class="bi bi-person-x d-block mb-2"></i>User not found</div></div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($u1 && $u2): ?>

    <!-- Stat Comparison Table -->
    <div class="row g-4 mb-4">
      <div class="col-12 col-lg-7">
        <div class="ga-card">
          <div class="ga-card-header"><i class="bi bi-table text-primary-ga"></i> Stats Comparison</div>
          <div class="ga-card-body p-0">
            <table class="table mb-0">
              <thead>
                <tr>
                  <th style="width:40%">Metric</th>
                  <th class="text-center" style="color:var(--ga-primary)"><?= htmlspecialchars($u1['login']) ?></th>
                  <th class="text-center" style="color:var(--ga-accent)"><?= htmlspecialchars($u2['login']) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($cmpRows as $row): ?>
                <tr>
                  <td class="text-muted fw-500" style="font-size:.875rem"><?= htmlspecialchars($row['label']) ?></td>
                  <td class="text-center fw-700 <?= $row['win']==='user1' ? 'text-success' : '' ?>">
                    <?= is_int($row['v1']) ? number_format($row['v1']) : htmlspecialchars($row['v1'] ?? '—') ?>
                    <?= $row['win']==='user1' ? '<i class="bi bi-trophy-fill text-warning ms-1" style="font-size:.8rem"></i>' : '' ?>
                  </td>
                  <td class="text-center fw-700 <?= $row['win']==='user2' ? 'text-success' : '' ?>">
                    <?= is_int($row['v2']) ? number_format($row['v2']) : htmlspecialchars($row['v2'] ?? '—') ?>
                    <?= $row['win']==='user2' ? '<i class="bi bi-trophy-fill text-warning ms-1" style="font-size:.8rem"></i>' : '' ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Radar Chart -->
      <div class="col-12 col-lg-5">
        <div class="ga-card h-100">
          <div class="ga-card-header"><i class="bi bi-radar text-accent-ga"></i> Comparison Radar</div>
          <div class="ga-card-body">
            <div class="chart-container-lg">
              <canvas id="radarChart"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Language comparison -->
    <div class="row g-4">
      <div class="col-12 col-md-6">
        <div class="ga-card">
          <div class="ga-card-header" style="border-left:3px solid var(--ga-primary)">
            <i class="bi bi-code-slash text-primary-ga"></i>
            <?= htmlspecialchars($u1['login']) ?>'s Languages
          </div>
          <div class="ga-card-body">
            <?php if ($langs1): ?>
            <div class="chart-container"><canvas id="langChart1"></canvas></div>
            <?php else: ?>
            <div class="ga-empty py-4">No language data.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-6">
        <div class="ga-card">
          <div class="ga-card-header" style="border-left:3px solid var(--ga-accent)">
            <i class="bi bi-code-slash text-accent-ga"></i>
            <?= htmlspecialchars($u2['login']) ?>'s Languages
          </div>
          <div class="ga-card-body">
            <?php if ($langs2): ?>
            <div class="chart-container"><canvas id="langChart2"></canvas></div>
            <?php else: ?>
            <div class="ga-empty py-4">No language data.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <script>
    const radarData1 = <?= json_encode($radarData1 ?? []) ?>;
    const radarData2 = <?= json_encode($radarData2 ?? []) ?>;
    const langs1     = <?= json_encode($langs1) ?>;
    const langs2     = <?= json_encode($langs2) ?>;

    document.addEventListener('DOMContentLoaded', () => {
      renderCompareChart('radarChart', '<?= addslashes($u1['login']) ?>', '<?= addslashes($u2['login']) ?>', radarData1, radarData2);
      if (Object.keys(langs1).length) renderLanguageChart('langChart1', langs1);
      if (Object.keys(langs2).length) renderLanguageChart('langChart2', langs2);
    });
    </script>

    <?php endif; // u1 && u2 ?>
    <?php endif; // user1 || user2 ?>

  </main>
</div>

<?php require_once 'includes/footer.php'; ?>
