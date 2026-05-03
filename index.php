<?php
// ============================================================
//  Home Page — Landing + Search
// ============================================================
$pageTitle  = 'Home';
$activeMenu = 'home';
require_once 'includes/config.php';
require_once 'includes/header.php';
?>

<div class="ga-main-full">

  <!-- ===== HERO ============================= -->
  <section class="hero-section">
    <div class="hero-bg"></div>
    <div class="container text-center position-relative z-1">

      <!-- Badge -->
      <div class="d-inline-flex align-items-center gap-2 ga-badge ga-badge-primary mb-4 px-3 py-2 fade-in-up" style="font-size:.85rem;">
        <i class="bi bi-stars"></i> GitHub Profile Analytics Dashboard
      </div>

      <!-- Title -->
      <h1 class="hero-title mb-4 fade-in-up delay-1">
        Analyze Any<br>
        <span class="hero-gradient-text">GitHub Profile</span>
      </h1>

      <p class="hero-subtitle mx-auto mb-5 fade-in-up delay-2">
        Deep insights into repositories, languages, activity, and contributions.
        Compare profiles, track favorites, and visualize GitHub data beautifully.
      </p>

      <!-- Search Box -->
      <div class="d-flex justify-content-center mb-4 fade-in-up delay-3">
        <div class="position-relative w-100" style="max-width:560px">
          <form class="hero-search-box" action="dashboard.php" method="GET" id="heroSearchForm">
            <i class="bi bi-github text-muted fs-5"></i>
            <input type="text" name="user" id="heroSearchInput"
                   placeholder="Enter a GitHub username… e.g. torvalds"
                   autocomplete="off" required />
            <button type="submit" class="hero-search-btn">
              <i class="bi bi-search me-1"></i>Analyze
            </button>
          </form>
          <div class="autocomplete-dropdown" id="heroAutocomplete"></div>
        </div>
      </div>

      <!-- Quick examples -->
      <p class="text-muted small fade-in-up delay-4 mb-5">
        Try:
        <?php foreach(['torvalds', 'gaearon', 'sindresorhus', 'tj'] as $ex): ?>
        <a href="dashboard.php?user=<?= $ex ?>" class="link-primary mx-1 fw-500"><?= $ex ?></a>
        <?php endforeach; ?>
      </p>

      <!-- Stats Banner -->
      <div class="row g-3 justify-content-center fade-in-up delay-5" style="max-width:600px;margin:0 auto;">
        <div class="col-4">
          <div class="ga-card p-3 text-center">
            <div class="fw-800 fs-4 text-primary-ga">8</div>
            <div class="text-muted small">Dashboard Pages</div>
          </div>
        </div>
        <div class="col-4">
          <div class="ga-card p-3 text-center">
            <div class="fw-800 fs-4 text-primary-ga">6+</div>
            <div class="text-muted small">Chart Types</div>
          </div>
        </div>
        <div class="col-4">
          <div class="ga-card p-3 text-center">
            <div class="fw-800 fs-4 text-primary-ga">Live</div>
            <div class="text-muted small">GitHub API Data</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== FEATURES ========================= -->
  <section class="py-5 px-3">
    <div class="container">
      <div class="text-center mb-5">
        <h2 class="fw-800 mb-2">Everything You Need</h2>
        <p class="text-muted">Powerful features to explore and understand any GitHub profile</p>
      </div>

      <div class="row g-4">
        <?php
        $features = [
          ['icon'=>'bi-speedometer2',   'color'=>'primary', 'title'=>'Profile Dashboard',   'desc'=>'Full profile overview with stats cards, bio, followers, and activity charts.'],
          ['icon'=>'bi-folder2-open',   'color'=>'accent',  'title'=>'Repository Browser',  'desc'=>'Browse all repos with filters by language, sorting by stars/forks, and pagination.'],
          ['icon'=>'bi-activity',        'color'=>'green',   'title'=>'Activity Insights',   'desc'=>'Visual commit history, language trends, and contribution patterns over time.'],
          ['icon'=>'bi-columns-gap',    'color'=>'yellow',  'title'=>'Profile Comparison',  'desc'=>'Side-by-side comparison of two GitHub users with radar charts and stat diff.'],
          ['icon'=>'bi-heart-fill',     'color'=>'red',     'title'=>'Saved Favorites',     'desc'=>'Save interesting profiles to your MySQL favorites list for quick access later.'],
          ['icon'=>'bi-moon-stars-fill','color'=>'purple',  'title'=>'Dark Mode',           'desc'=>'Fully responsive dark/light mode that persists across sessions via localStorage.'],
        ];
        foreach ($features as $i => $f):
        ?>
        <div class="col-sm-6 col-lg-4">
          <div class="feature-card fade-in-up" style="animation-delay:<?= $i*.08 ?>s">
            <div class="feature-icon ga-stat-icon <?= $f['color'] ?>">
              <i class="bi <?= $f['icon'] ?>"></i>
            </div>
            <h5 class="fw-700 mb-2"><?= $f['title'] ?></h5>
            <p class="text-muted small mb-0"><?= $f['desc'] ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ===== CTA ============================= -->
  <section class="py-5 px-3">
    <div class="container">
      <div class="ga-card text-center p-5" style="background:linear-gradient(135deg,rgba(99,102,241,.12),rgba(6,182,212,.08));">
        <h3 class="fw-800 mb-2">Ready to dive in?</h3>
        <p class="text-muted mb-4">Search any GitHub username above to get started instantly.</p>
        <div class="d-flex gap-3 justify-content-center flex-wrap">
          <a href="compare.php" class="btn btn-outline-primary px-4">
            <i class="bi bi-columns-gap me-2"></i>Compare Profiles
          </a>
          <a href="favorites.php" class="btn btn-outline-secondary px-4">
            <i class="bi bi-heart me-2"></i>View Favorites
          </a>
        </div>
      </div>
    </div>
  </section>

</div><!-- end ga-main-full -->

<?php require_once 'includes/footer.php'; ?>
