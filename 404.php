<?php
// ============================================================
//  404 / Error Page
// ============================================================
require_once 'includes/config.php';

$type    = $_GET['type']  ?? 'generic';   // user | repo | generic
$user    = htmlspecialchars($_GET['user']  ?? '');
$repo    = htmlspecialchars($_GET['repo']  ?? '');
$error   = htmlspecialchars($_GET['error'] ?? '');

// Set HTTP 404 status
http_response_code(404);

$pageTitle  = '404 — Not Found';
$activeMenu = '';
require_once 'includes/header.php';
?>

<div class="ga-main-full">
  <div class="page-404">

    <!-- Error code -->
    <div class="error-code">404</div>

    <!-- GitHub Octocat style icon -->
    <div class="mb-4" style="font-size:5rem;opacity:.7">🐙</div>

    <h2 class="fw-800 mb-2">
      <?php if ($type === 'user'): ?>
        GitHub User Not Found
      <?php elseif ($type === 'repo'): ?>
        Repository Not Found
      <?php else: ?>
        Page Not Found
      <?php endif; ?>
    </h2>

    <p class="text-muted mb-4" style="max-width:480px;line-height:1.7">
      <?php if ($type === 'user' && $user): ?>
        The GitHub user <strong>"<?= $user ?>"</strong> does not exist, or the profile is not accessible.
        <?php if ($error): ?><br><span class="text-danger small"><?= $error ?></span><?php endif; ?>
      <?php elseif ($type === 'repo' && $user && $repo): ?>
        The repository <strong>"<?= $user ?>/<?= $repo ?>"</strong> was not found on GitHub.
      <?php else: ?>
        The page you're looking for doesn't exist. This could be because the URL is incorrect
        or the resource has been moved.
      <?php endif; ?>
    </p>

    <!-- API Rate limit hint -->
    <?php if (str_contains(strtolower($error), 'rate limit') || str_contains(strtolower($error), '403')): ?>
    <div class="ga-alert ga-alert-error mb-4" style="max-width:480px">
      <i class="bi bi-speedometer2 me-2"></i>
      <strong>API Rate Limit Exceeded.</strong><br>
      Add a GitHub Personal Access Token in <code>includes/config.php</code> to increase the limit to 5,000 req/hr.
    </div>
    <?php endif; ?>

    <!-- Action buttons -->
    <div class="d-flex gap-3 flex-wrap justify-content-center">
      <a href="index.php" class="btn btn-primary px-4">
        <i class="bi bi-house me-2"></i>Back to Home
      </a>
      <?php if ($user): ?>
      <a href="index.php?prefill=<?= urlencode($user) ?>" class="btn btn-outline-secondary px-4">
        <i class="bi bi-search me-2"></i>Try Another Username
      </a>
      <?php endif; ?>
      <a href="javascript:history.back()" class="btn btn-outline-secondary px-4">
        <i class="bi bi-arrow-left me-2"></i>Go Back
      </a>
    </div>

    <!-- Suggestions -->
    <div class="mt-5">
      <div class="text-muted small mb-3">Popular profiles to try:</div>
      <div class="d-flex flex-wrap gap-2 justify-content-center">
        <?php foreach (['torvalds','gaearon','sindresorhus','tj','yyx990803','addyosmani'] as $ex): ?>
        <a href="dashboard.php?user=<?= $ex ?>" class="contributor-chip">
          <img src="https://github.com/<?= $ex ?>.png?size=28" alt="<?= $ex ?>"
               onerror="this.src='https://ui-avatars.com/api/?name=<?= $ex ?>&size=28&background=6366f1&color=fff'">
          <?= $ex ?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
