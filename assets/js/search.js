/* ============================================================
   search.js — AJAX autocomplete for username search inputs
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {

  // Attach autocomplete to any input with [data-autocomplete]
  // OR to #navSearchInput automatically
  const targets = [
    { inputId: 'navSearchInput',    dropId: 'navAutocomplete' },
    { inputId: 'heroSearchInput',   dropId: 'heroAutocomplete' },
    { inputId: 'user1SearchInput',  dropId: 'user1Autocomplete' },
    { inputId: 'user2SearchInput',  dropId: 'user2Autocomplete' },
  ];

  targets.forEach(({ inputId, dropId }) => {
    const input = document.getElementById(inputId);
    const drop  = document.getElementById(dropId);
    if (!input || !drop) return;
    setupAutocomplete(input, drop);
  });

  function setupAutocomplete(input, dropdown) {
    let timer;
    let focusedIdx = -1;
    let items = [];

    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) { hide(); return; }
      timer = setTimeout(() => fetchSuggestions(q), 300);
    });

    input.addEventListener('keydown', (e) => {
      if (!dropdown.classList.contains('show')) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); moveFocus(1); }
      if (e.key === 'ArrowUp')   { e.preventDefault(); moveFocus(-1); }
      if (e.key === 'Enter' && focusedIdx >= 0) {
        e.preventDefault();
        items[focusedIdx]?.click();
      }
      if (e.key === 'Escape') hide();
    });

    document.addEventListener('click', (e) => {
      if (!dropdown.contains(e.target) && e.target !== input) hide();
    });

    function moveFocus(dir) {
      focusedIdx = Math.max(0, Math.min(items.length - 1, focusedIdx + dir));
      items.forEach((el, i) => el.classList.toggle('focused', i === focusedIdx));
    }

    function hide() {
      dropdown.classList.remove('show');
      focusedIdx = -1;
    }

    function fetchSuggestions(q) {
      fetch(`api/autocomplete.php?q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(data => {
          dropdown.innerHTML = '';
          if (!data.items || !data.items.length) { hide(); return; }

          data.items.forEach(user => {
            const a = document.createElement('a');
            a.className = 'autocomplete-item';
            a.href = `dashboard.php?user=${encodeURIComponent(user.login)}`;
            a.innerHTML = `
              <img src="${user.avatar_url}" alt="${user.login}" loading="lazy">
              <span>${user.login}</span>
            `;
            a.addEventListener('mousedown', (e) => {
              e.preventDefault();
              input.value = user.login;
              hide();
              // Also submit form if inside one
              const form = input.closest('form');
              if (form) { form.submit(); }
            });
            dropdown.appendChild(a);
          });

          items = Array.from(dropdown.querySelectorAll('.autocomplete-item'));
          focusedIdx = -1;
          dropdown.classList.add('show');
        })
        .catch(() => hide());
    }
  }
});
