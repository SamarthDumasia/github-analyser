/* ============================================================
   charts.js — Chart.js chart builders for GitAnalyzer
   ============================================================ */

window.__gaCharts = [];

// ── Language Colors Map ───────────────────────────────────────
const LANG_COLORS = {
  JavaScript:  '#f1e05a', TypeScript: '#3178c6', Python:    '#3572a5',
  PHP:         '#4f5d95', Java:       '#b07219', 'C++':     '#f34b7d',
  C:           '#555555', Ruby:       '#701516', Go:        '#00add8',
  Rust:        '#dea584', Swift:      '#f05138', Kotlin:    '#a97bff',
  HTML:        '#e34c26', CSS:        '#563d7c', Shell:     '#89e051',
  Dart:        '#00b4ab', Scala:      '#c22d40', R:         '#198ce7',
  'C#':        '#178600', Vue:        '#41b883', Svelte:    '#ff3e00',
};

function getLangColor(lang, i) {
  return LANG_COLORS[lang] || `hsl(${(i * 57 + 180) % 360}, 70%, 55%)`;
}

// ── Utility: register chart ───────────────────────────────────
function registerChart(chart) {
  window.__gaCharts.push(chart);
  return chart;
}

// ── a) Language Usage Doughnut ────────────────────────────────
window.renderLanguageChart = function(canvasId, languages) {
  const ctx = document.getElementById(canvasId);
  if (!ctx || !languages || !Object.keys(languages).length) return;

  const labels = Object.keys(languages);
  const values = Object.values(languages);
  const colors = labels.map((l, i) => getLangColor(l, i));

  const chart = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{ data: values, backgroundColor: colors, borderWidth: 3,
        borderColor: getComputedStyle(document.documentElement).getPropertyValue('--ga-surface').trim() || '#fff',
        hoverOffset: 8 }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'right',
          labels: {
            color: getComputedStyle(document.documentElement).getPropertyValue('--ga-text').trim() || '#000',
            font: { family: 'Inter', size: 12 },
            padding: 12, usePointStyle: true,
          }
        },
        tooltip: {
          callbacks: {
            label: (ctx) => {
              const total = ctx.dataset.data.reduce((a,b) => a+b, 0);
              const pct = ((ctx.parsed / total) * 100).toFixed(1);
              return ` ${ctx.label}: ${pct}%`;
            }
          }
        }
      }
    }
  });
  return registerChart(chart);
};

// ── b) Repos Activity Bar Chart ───────────────────────────────
window.renderActivityChart = function(canvasId, repos) {
  const ctx = document.getElementById(canvasId);
  if (!ctx || !repos || !repos.length) return;

  // Recent 12 repos, by push date month
  const grouped = {};
  repos.slice(0, 30).forEach(r => {
    if (!r.updated_at) return;
    const month = r.updated_at.substring(0, 7); // YYYY-MM
    grouped[month] = (grouped[month] || 0) + 1;
  });
  const sorted  = Object.keys(grouped).sort();
  const labels  = sorted.map(m => {
    const d = new Date(m + '-01');
    return d.toLocaleString('default', { month: 'short', year: '2-digit' });
  });
  const values  = sorted.map(m => grouped[m]);

  const chart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Repos Updated',
        data: values,
        backgroundColor: 'rgba(99,102,241,0.75)',
        borderRadius: 6,
        borderSkipped: false,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false }, ticks: { color: '#94a3b8' } },
        y: { grid: { color: 'rgba(148,163,184,.15)' }, ticks: { color: '#94a3b8', stepSize: 1 }, beginAtZero: true }
      }
    }
  });
  return registerChart(chart);
};

// ── c) Stars per Repo Horizontal Bar ─────────────────────────
window.renderStarsChart = function(canvasId, repos) {
  const ctx = document.getElementById(canvasId);
  if (!ctx || !repos || !repos.length) return;

  const top = repos.filter(r => r.stargazers_count > 0)
                   .sort((a,b) => b.stargazers_count - a.stargazers_count)
                   .slice(0, 10);
  if (!top.length) return;

  const chart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: top.map(r => r.name.length > 20 ? r.name.substring(0,18)+'…' : r.name),
      datasets: [{
        label: 'Stars',
        data: top.map(r => r.stargazers_count),
        backgroundColor: 'rgba(245,158,11,0.8)',
        borderRadius: 6,
        borderSkipped: false,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false, indexAxis: 'y',
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { color: 'rgba(148,163,184,.15)' }, ticks: { color: '#94a3b8' }, beginAtZero: true },
        y: { grid: { display: false }, ticks: { color: '#94a3b8', font: { size: 11 } } }
      }
    }
  });
  return registerChart(chart);
};

// ── d) Compare Radar Chart ────────────────────────────────────
window.renderCompareChart = function(canvasId, user1, user2, data1, data2) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return;

  const chart = new Chart(ctx, {
    type: 'radar',
    data: {
      labels: ['Repos', 'Followers', 'Following', 'Gists', 'Stars (×10)'],
      datasets: [
        {
          label: user1,
          data: data1,
          backgroundColor: 'rgba(99,102,241,0.2)',
          borderColor: '#6366f1',
          pointBackgroundColor: '#6366f1',
          borderWidth: 2,
        },
        {
          label: user2,
          data: data2,
          backgroundColor: 'rgba(6,182,212,0.2)',
          borderColor: '#06b6d4',
          pointBackgroundColor: '#06b6d4',
          borderWidth: 2,
        }
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: {
        legend: {
          labels: { color: getComputedStyle(document.documentElement).getPropertyValue('--ga-text').trim() || '#000', font: { family: 'Inter' } }
        }
      },
      scales: {
        r: {
          grid:       { color: 'rgba(148,163,184,.2)' },
          angleLines: { color: 'rgba(148,163,184,.2)' },
          ticks:      { color: '#94a3b8', backdropColor: 'transparent' }
        }
      }
    }
  });
  return registerChart(chart);
};

// ── e) Weekly Commit Activity Line Chart ─────────────────────
window.renderWeeklyChart = function(canvasId, weeklyData) {
  const ctx = document.getElementById(canvasId);
  if (!ctx || !weeklyData || !weeklyData.length) return;

  const recent = weeklyData.slice(-26);
  const labels = recent.map((_, i) => {
    const d = new Date();
    d.setDate(d.getDate() - ((recent.length - i) * 7));
    return d.toLocaleDateString('default', { month: 'short', day: 'numeric' });
  });

  const chart = new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [{
        label: 'Commits',
        data: recent.map(w => w.total || 0),
        fill: true,
        backgroundColor: 'rgba(99,102,241,0.12)',
        borderColor: '#6366f1',
        borderWidth: 2,
        pointRadius: 3,
        pointBackgroundColor: '#6366f1',
        tension: 0.4,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false }, ticks: { color: '#94a3b8', maxTicksLimit: 8 } },
        y: { grid: { color: 'rgba(148,163,184,.15)' }, ticks: { color: '#94a3b8' }, beginAtZero: true }
      }
    }
  });
  return registerChart(chart);
};

// ── f) Language Bar for Repo Detail ──────────────────────────
window.renderLangBarChart = function(canvasId, languages) {
  const ctx = document.getElementById(canvasId);
  if (!ctx || !languages || !Object.keys(languages).length) return;

  const labels = Object.keys(languages);
  const values = Object.values(languages);
  const total  = values.reduce((a,b) => a+b, 0);
  const colors = labels.map((l, i) => getLangColor(l, i));

  const chart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Bytes',
        data: values,
        backgroundColor: colors,
        borderRadius: 6,
        borderSkipped: false,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: (ctx) => {
              const pct = ((ctx.parsed.y / total) * 100).toFixed(1);
              return ` ${ctx.label}: ${pct}% (${ctx.parsed.y.toLocaleString()} bytes)`;
            }
          }
        }
      },
      scales: {
        x: { grid: { display: false }, ticks: { color: '#94a3b8' } },
        y: { grid: { color: 'rgba(148,163,184,.15)' }, ticks: { color: '#94a3b8' }, beginAtZero: true }
      }
    }
  });
  return registerChart(chart);
};
