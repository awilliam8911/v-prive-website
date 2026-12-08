(() => {
  'use strict';
  const search = document.querySelector('#admin-module-search');
  const grid = document.querySelector('.admin-module-links');
  if (!search || !grid) return;
  const links = [...grid.querySelectorAll('.admin-module-link')];
  links.forEach((link) => {
    link.dataset.adminSearch = (link.textContent || '').replace(/\s+/g, ' ').trim().toLocaleLowerCase();
    link.setAttribute('data-admin-module', 'true');
  });
  const status = document.querySelector('#admin-module-search-status');
  const apply = () => {
    const query = search.value.trim().toLocaleLowerCase();
    let visible = 0;
    links.forEach((link) => {
      const match = !query || link.dataset.adminSearch.includes(query);
      link.hidden = !match;
      if (match) visible += 1;
    });
    if (status) status.textContent = query ? visible + ' of ' + links.length + ' tools match your search' : links.length + ' tools available for your permissions';
    grid.classList.toggle('is-filtered', Boolean(query));
    let empty = grid.querySelector('.admin-module-empty');
    if (!empty) {
      empty = document.createElement('p');
      empty.className = 'admin-module-empty';
      empty.setAttribute('role', 'status');
      empty.textContent = 'No management tools match that search. Try another term.';
      grid.append(empty);
    }
    empty.hidden = visible > 0;
  };
  search.addEventListener('input', apply);
  search.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && search.value) { search.value = ''; apply(); }
  });
  document.addEventListener('keydown', (event) => {
    if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return;
    const target = event.target;
    if (target && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName))) return;
    event.preventDefault();
    search.focus();
  });
  apply();
})();
