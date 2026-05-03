<?php
// ============================================================
//  Global Header / HTML <head> + Top Navbar
// ============================================================
// Usage: require_once 'includes/header.php';
// Expected variables (set by calling page before require):
//   $pageTitle   — string, page-specific title
//   $activeMenu  — string, matches sidebar id; e.g. 'dashboard'
// ============================================================
require_once __DIR__ . '/config.php';

$pageTitle  = $pageTitle  ?? APP_NAME;
$activeMenu = $activeMenu ?? '';
$fullTitle  = $pageTitle . ' | ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="GitAnalyzer — Analyze any GitHub profile with beautiful charts and insights." />
  <title><?= htmlspecialchars($fullTitle) ?></title>

  <!-- Bootstrap 5 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" />
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <!-- Custom CSS -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />
</head>
<body>

<!-- ===== TOP NAVBAR ===== -->
<nav class="navbar navbar-expand-lg ga-navbar px-3 px-lg-4" id="mainNavbar">
  <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
    <span class="brand-icon"><i class="bi bi-github"></i></span>
    <span class="brand-text">Git<span class="brand-accent">Analyzer</span></span>
  </a>

  <button class="navbar-toggler ms-auto me-2 border-0" type="button"
          data-bs-toggle="collapse" data-bs-target="#navCollapse"
          aria-controls="navCollapse" aria-expanded="false" aria-label="Toggle navigation">
    <i class="bi bi-list fs-4"></i>
  </button>

  <div class="collapse navbar-collapse" id="navCollapse">
    <!-- Quick search in navbar -->
    <form class="d-flex ms-auto me-2 position-relative" id="navSearchForm"
          action="<?= BASE_URL ?>/dashboard.php" method="GET">
      <div class="input-group ga-nav-search">
        <span class="input-group-text border-0 bg-transparent">
          <i class="bi bi-search text-muted"></i>
        </span>
        <input type="text" class="form-control border-0 bg-transparent shadow-none"
               id="navSearchInput" name="user"
               placeholder="Search GitHub username…"
               autocomplete="off" />
        <div class="autocomplete-dropdown" id="navAutocomplete"></div>
      </div>
    </form>

    <!-- Nav links -->
    <ul class="navbar-nav align-items-lg-center gap-1">
      <li class="nav-item">
        <a class="nav-link<?= $activeMenu==='home'?' active':'' ?>"
           href="<?= BASE_URL ?>/index.php">
          <i class="bi bi-house me-1"></i>Home
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link<?= $activeMenu==='compare'?' active':'' ?>"
           href="<?= BASE_URL ?>/compare.php">
          <i class="bi bi-columns-gap me-1"></i>Compare
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link<?= $activeMenu==='favorites'?' active':'' ?>"
           href="<?= BASE_URL ?>/favorites.php">
          <i class="bi bi-heart me-1"></i>Favorites
        </a>
      </li>
      <!-- Dark / Light mode toggle -->
      <li class="nav-item ms-lg-2">
        <button class="btn btn-sm ga-theme-toggle" id="themeToggle" title="Toggle dark/light mode">
          <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
        </button>
      </li>
    </ul>
  </div>
</nav>
<!-- End Navbar -->
