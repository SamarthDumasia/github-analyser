<?php
// ============================================================
//  Activity & Insights Page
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

// Fetch data
$eventsResult = $api->getEvents($user, 30);
$reposResult  = $api->getRepos($user);
$langs        = $api->aggregateLanguages($user);
$events       = $eventsResult['data'] ?? [];
$repos        = $reposResult['data'] ?? [];

// Build event timeline
$eventTypeMap = [
    'PushEvent'               => ['icon'=>'bi-arrow-up-circle',   'class'=>'event-push',  'label'=>'Push'],
    'PullRequestEvent'        => ['icon'=>'bi-git',               'class'=>'event-pr',    'label'=>'Pull Request'],
    'IssuesEvent'             => ['icon'=>'bi-bug',               'class'=>'event-issue',  'label'=>'Issue'],
    'WatchEvent'              => ['icon'=>'bi-star',              'class'=>'event-star',   'label'=>'Starred'],
    'ForkEvent'               => ['icon'=>'bi-diagram-2',         'class'=>'event-fork',   'label'=>'Fork'],
    'CreateEvent'             => ['icon'=>'bi-plus-circle',       'class'=>'event-push',   'label'=>'Create'],
    'DeleteEvent'             => ['icon'=>'bi-trash',             'class'=>'event-issue',  'label'=>'Delete'],
    'IssueCommentEvent'       => ['icon'=>'bi-chat-dots',         'class'=>'event-pr',     'label'=>'Comment'],
    'ReleaseEvent'            => ['icon'=>'bi-tag',               'class'=>'event-star',   'label'=>'Release'],
];

// Monthly commit activity from repos
$monthlyActivity = [];
foreach ($repos as $repo) {
    if (empty($repo['updated_at'])) continue;
    $month = substr($repo['updated_at'], 0, 7);
    $monthlyActivity[$month] = ($monthlyActivity[$month] ?? 0) + 1;
}
ksort($monthlyActivity);
$lastMonths = array_slice($monthlyActivity, -12, 12, true);

// Most used languages (repo count)
$topLangs = array_slice($langs, 0, 8, true);

// Event type counts
$eventCounts = [];
foreach ($events as $ev) {
    $type = $ev['type'] ?? 'Other';
    $eventCounts[$type] = ($eventCounts[$type] ?? 0) + 1;
}

$pageTitle  = 'Activity — ' . $u['login'];
$activeMenu = 'activity';
require_once 'includes/header.php';
?>

<div class="d-flex">
  <?php require_once 'includes/sidebar.php'; ?>

  <main class="ga-main flex-grow-1">

    <!-- Header -->
    <div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
      <img src="<?= htmlspecialchars($u['avatar_url']) ?>" alt="" class="rounded-circle" width="48" height="48">
      <div>
        <h4 class="fw-800 mb-0">Activity &amp; Insights</h4>
        <div class="text-muted small">@<?= htmlspecialchars($u['login']) ?></div>
      </div>
      <a href="dashboard.php?user=<?= urlencode($user) ?>" class="btn btn-sm btn-outline-secondary ms-auto">
        <i class="bi bi-speedometer2 me-1"></i>Dashboard
      </a>
    </div>

    <!-- Quick event stats -->
    <div class="row g-3 mb-4">
      <?php
      $evStatColors = ['PushEvent'=>'green','PullRequestEvent'=>'primary','IssuesEvent'=>'red','WatchEvent'=>'yellow','ForkEvent'=>'accent'];
      foreach (array_slice($eventCounts, 0, 5, true) as $type => $count):
        $ev   = $eventTypeMap[$type] ?? ['icon'=>'bi-activity','class'=>'event-default','label'=>str_replace('Event','', $type)];
        $color= $evStatColors[$type] ?? 'primary';
      ?>
      <div class="col-6 col-md-4 col-lg-2-4">
        <div class="ga-stat-card">
          <div class="ga-stat-icon <?= $color ?>"><i class="bi <?= $ev['icon'] ?>"></i></div>
          <div>
            <div class="ga-stat-value"><?= $count ?></div>
            <div class="ga-stat-label"><?= $ev['label'] ?></div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="row g-4">

      <!-- Monthly activity chart -->
      <div class="col-12 col-lg-8">
        <div class="ga-card mb-4">
          <div class="ga-card-header">
            <i class="bi bi-bar-chart text-primary-ga"></i> Monthly Repository Activity (Last 12 months)
          </div>
          <div class="ga-card-body">
            <div class="chart-container-lg">
              <canvas id="monthlyChart"></canvas>
            </div>
          </div>
        </div>

        <!-- Language distribution -->
        <?php if ($topLangs): ?>
        <div class="ga-card mb-4">
          <div class="ga-card-header"><i class="bi bi-pie-chart text-accent-ga"></i> Language Distribution</div>
          <div class="ga-card-body">
            <div class="row g-3 align-items-center">
              <div class="col-12 col-md-6">
                <div class="chart-container">
                  <canvas id="actLangChart"></canvas>
                </div>
              </div>
              <div class="col-12 col-md-6">
                <?php
                $colors = ['#6366f1','#06b6d4','#10b981','#f59e0b','#8b5cf6','#ef4444','#f1e05a','#3178c6'];
                $total  = array_sum($topLangs);
                $ci     = 0;
                foreach ($topLangs as $lang => $count):
                  $pct = $total > 0 ? round($count/$total*100) : 0;
                ?>
                <div class="mb-2">
                  <div class="d-flex justify-content-between mb-1" style="font-size:.85rem">
                    <span class="d-flex align-items-center gap-1">
                      <span class="lang-dot" style="background:<?= $colors[$ci%count($colors)] ?>"></span>
                      <?= htmlspecialchars($lang) ?>
                    </span>
                    <span class="text-muted"><?= $count ?> repos (<?= $pct ?>%)</span>
                  </div>
                  <div class="compare-bar">
                    <div class="compare-bar-fill" style="width:<?= $pct ?>%;background:<?= $colors[$ci%count($colors)] ?>"></div>
                  </div>
                </div>
                <?php $ci++; endforeach; ?>
              </div>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Event timeline -->
      <div class="col-12 col-lg-4">
        <div class="ga-card">
          <div class="ga-card-header"><i class="bi bi-clock-history text-green"></i> Recent Public Events</div>
          <div class="ga-card-body p-3" style="max-height:520px;overflow-y:auto;">
            <?php if (empty($events)): ?>
            <div class="ga-empty"><i class="bi bi-calendar-x d-block mb-2"></i>No public events found.</div>
            <?php else: ?>
            <?php foreach ($events as $ev):
              $type   = $ev['type'] ?? 'Other';
              $style  = $eventTypeMap[$type] ?? ['icon'=>'bi-activity','class'=>'event-default','label'=>'Event'];
              $repo   = $ev['repo']['name'] ?? '';
              $date   = $ev['created_at'] ?? '';
              $payload= $ev['payload'] ?? [];
              $detail = '';
              if ($type === 'PushEvent') {
                  $commits = $payload['commits'] ?? [];
                  $detail  = count($commits) . ' commit(s)' . (!empty($commits[0]['message']) ? ': ' . mb_strimwidth($commits[0]['message'],0,50,'…') : '');
              } elseif ($type === 'PullRequestEvent') {
                  $detail = ($payload['action']??'') . ' PR: ' . mb_strimwidth($payload['pull_request']['title']??'',0,50,'…');
              } elseif ($type === 'IssuesEvent') {
                  $detail = ($payload['action']??'') . ' issue: ' . mb_strimwidth($payload['issue']['title']??'',0,50,'…');
              } elseif ($type === 'WatchEvent') {
                  $detail = 'Starred ' . $repo;
              } elseif ($type === 'ForkEvent') {
                  $detail = 'Forked to ' . ($payload['forkee']['full_name'] ?? $repo);
              } elseif ($type === 'CreateEvent') {
                  $detail = 'Created ' . ($payload['ref_type']??'') . ' in ' . $repo;
              }
            ?>
            <div class="event-item">
              <div class="event-icon <?= $style['class'] ?>"><i class="bi <?= $style['icon'] ?>"></i></div>
              <div class="flex-grow-1 overflow-hidden">
                <div class="fw-600 text-truncate" style="font-size:.875rem"><?= $style['label'] ?></div>
                <div class="text-muted text-truncate" style="font-size:.8rem">
                  <?= htmlspecialchars($detail ?: $repo) ?>
                </div>
                <div class="text-muted" style="font-size:.75rem">
                  <?= $date ? date('d M Y, H:i', strtotime($date)) : '' ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>

    </div><!-- /row -->
  </main>
</div>

<script>
const monthlyLabels = <?= json_encode(array_map(fn($m) => date('M Y', strtotime($m.'-01')), array_keys($lastMonths))) ?>;
const monthlyData   = <?= json_encode(array_values($lastMonths)) ?>;
const topLangs      = <?= json_encode($topLangs) ?>;

document.addEventListener('DOMContentLoaded', () => {
  // Monthly bar chart
  const ctx1 = document.getElementById('monthlyChart');
  if (ctx1) {
    const chart = new Chart(ctx1, {
      type: 'bar',
      data: {
        labels: monthlyLabels,
        datasets: [{
          label: 'Repo Activity',
          data: monthlyData,
          backgroundColor: 'rgba(99,102,241,.75)',
          borderRadius: 6,
        }]
      },
      options: {
        responsive:true, maintainAspectRatio:false,
        plugins:{ legend:{display:false} },
        scales:{
          x:{ grid:{display:false}, ticks:{color:'#94a3b8'} },
          y:{ grid:{color:'rgba(148,163,184,.15)'}, ticks:{color:'#94a3b8'}, beginAtZero:true }
        }
      }
    });
    window.__gaCharts.push(chart);
  }

  // Language doughnut
  if (Object.keys(topLangs).length) renderLanguageChart('actLangChart', topLangs);
});
</script>

<?php require_once 'includes/footer.php'; ?>
