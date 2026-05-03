/* ============================================================
   main.js — Theme toggle, sidebar, helpers
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {

  // ── DARK / LIGHT MODE TOGGLE ──────────────────────────────
  const html      = document.documentElement;
  const toggleBtn = document.getElementById('themeToggle');
  const themeIcon = document.getElementById('themeIcon');

  const STORED_THEME = localStorage.getItem('ga-theme') || 'light';
  applyTheme(STORED_THEME);

  if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      const next = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
      applyTheme(next);
      localStorage.setItem('ga-theme', next);
    });
  }

  function applyTheme(theme) {
    html.setAttribute('data-bs-theme', theme);
    if (themeIcon) {
      themeIcon.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
    }
    // Refresh any open charts to pick up new colors
    if (window.__gaCharts) {
      window.__gaCharts.forEach(c => { try { c.update(); } catch(e){} });
    }
  }

  // ── SIDEBAR TOGGLE (mobile) ───────────────────────────────
  const sidebar    = document.getElementById('sidebar');
  const sidebarTog = document.getElementById('sidebarToggle');

  if (sidebarTog && sidebar) {
    sidebarTog.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', (e) => {
      if (sidebar.classList.contains('open') &&
          !sidebar.contains(e.target) && !sidebarTog.contains(e.target)) {
        sidebar.classList.remove('open');
      }
    });
  }

  // Close sidebar on outside click on mobile
  document.addEventListener('click', (e) => {
    if (!sidebar) return;
    if (window.innerWidth < 992 &&
        sidebar.classList.contains('open') &&
        !sidebar.contains(e.target)) {
      sidebar.classList.remove('open');
    }
  });

  // ── TOOLTIPS ─────────────────────────────────────────────
  const tooltipEls = document.querySelectorAll('[data-bs-toggle="tooltip"]');
  tooltipEls.forEach(el => new bootstrap.Tooltip(el, { trigger: 'hover' }));

  // ── ACTIVE NAV LINK HIGHLIGHT ─────────────────────────────
  const currentPage = window.location.pathname.split('/').pop();
  document.querySelectorAll('.sidebar-item').forEach(link => {
    if (link.getAttribute('href') && link.getAttribute('href').includes(currentPage)) {
      link.classList.add('active');
    }
  });

  // ── FADE-IN ANIMATION on cards ───────────────────────────
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.style.opacity = '1';
        e.target.style.transform = 'translateY(0)';
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.ga-stat-card, .repo-card, .ga-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(12px)';
    el.style.transition = 'opacity .4s ease, transform .4s ease';
    observer.observe(el);
  });

});

// ── FAVORITES TOGGLE (callable from pages) ───────────────────
window.toggleFavorite = function(username, btn) {
  const isFav = btn.dataset.fav === 'true';
  const action = isFav ? 'remove' : 'add';

  fetch(`api/favorites_api.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=${action}&username=${encodeURIComponent(username)}`
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      const newFav = !isFav;
      btn.dataset.fav = newFav.toString();
      const icon = btn.querySelector('i');
      if (icon) {
        icon.className = newFav ? 'bi bi-heart-fill' : 'bi bi-heart';
      }
      btn.classList.toggle('btn-danger', newFav);
      btn.classList.toggle('btn-outline-danger', !newFav);
      showToast(newFav ? '❤️ Added to favorites!' : '💔 Removed from favorites.');
    } else {
      showToast('⚠️ ' + (data.error || 'Action failed.'), 'warning');
    }
  })
  .catch(() => showToast('⚠️ Network error.', 'warning'));
};

// ── TOAST NOTIFICATION ────────────────────────────────────────
window.showToast = function(message, type = 'success') {
  let container = document.getElementById('ga-toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'ga-toast-container';
    container.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  const bgColor = type === 'warning' ? '#f59e0b' : type === 'error' ? '#ef4444' : '#6366f1';
  toast.style.cssText = `background:${bgColor};color:#fff;padding:12px 20px;border-radius:10px;
    font-size:.88rem;font-weight:500;box-shadow:0 4px 20px rgba(0,0,0,.25);
    animation:fadeInUp .3s ease;max-width:300px;`;
  toast.textContent = message;
  container.appendChild(toast);

  setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateY(8px)'; toast.style.transition = '.3s'; }, 2700);
  setTimeout(() => toast.remove(), 3100);
};
