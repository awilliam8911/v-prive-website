/* Progressive enhancement for the profile directory and motion-sensitive visitors. */
(() => {
  'use strict';
  const main = document.querySelector('main');
  if (main && !document.querySelector('.velora-skip-link')) {
    const skip = document.createElement('a');
    skip.className = 'velora-skip-link';
    skip.href = '#wp--skip-link--target';
    skip.textContent = 'Skip to content';
    document.body.prepend(skip);
    if (!main.id) main.id = 'wp--skip-link--target';
  }

  const motionPreference = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  const heroVideo = document.querySelector('.site-header-hero video');
  if (heroVideo) {
    const pauseForPreference = () => {
      if (motionPreference && motionPreference.matches) {
        heroVideo.pause();
        heroVideo.removeAttribute('autoplay');
      }
    };
    pauseForPreference();
    if (motionPreference && motionPreference.addEventListener) motionPreference.addEventListener('change', pauseForPreference);
    const hero = heroVideo.closest('.site-header-hero');
    if (hero && !hero.querySelector('.velora-motion-toggle')) {
      const control = document.createElement('button');
      control.type = 'button';
      control.className = 'velora-motion-toggle';
      control.setAttribute('aria-pressed', String(!heroVideo.paused));
      const label = () => {
        const playing = !heroVideo.paused;
        control.textContent = playing ? 'Pause background video' : 'Play background video';
        control.setAttribute('aria-pressed', String(playing));
      };
      control.addEventListener('click', () => {
        if (heroVideo.paused) {
          const play = heroVideo.play();
          if (play && typeof play.catch === 'function') play.catch(() => {});
        } else heroVideo.pause();
        label();
      });
      heroVideo.addEventListener('play', label);
      heroVideo.addEventListener('pause', label);
      hero.append(control);
      label();
    }
  }

  const form = document.querySelector('#model-filter');
  const list = document.querySelector('/'.replace('/', '') ? '.wp-block-query ul.wp-block-post-template' : '');
  if (!form || !list) return;
  const searchLabel = document.createElement('label');
  searchLabel.className = 'model-filter-search';
  searchLabel.textContent = 'Search profiles';
  const search = document.createElement('input');
  search.type = 'search';
  search.name = 'q';
  search.placeholder = 'Search by profile name';
  search.autocomplete = 'off';
  search.setAttribute('aria-label', 'Search profiles by name');
  searchLabel.append(search);
  form.insertBefore(searchLabel, form.firstChild);

  const sortLabel = document.createElement('label');
  sortLabel.className = 'model-filter-sort';
  sortLabel.textContent = 'Sort profiles';
  const sort = document.createElement('select');
  sort.name = 'sort';
  sort.setAttribute('aria-label', 'Sort profiles');
  [['recommended','Recommended'],['name-asc','Name A–Z'],['name-desc','Name Z–A']].forEach(([value,label]) => {
    const option = document.createElement('option'); option.value = value; option.textContent = label; sort.append(option);
  });
  sortLabel.append(sort);
  form.insertBefore(sortLabel, form.querySelector('.model-filter-advanced'));

  const cards = () => [...list.querySelectorAll(':scope > li')];
  const filterOptions = [
    ['language','Language'],
    ['gender','Gender'],
    ['service','Service']
  ];
  const slugLabel = (value) => value.split('-').map((part) => part.charAt(0).toUpperCase() + part.slice(1)).join(' ');
  const populateOptions = () => {
    filterOptions.forEach(([key]) => {
      const select = form.querySelector('select[name="' + key + '"]');
      if (!select) return;
      const previous = select.value;
      const values = new Set();
      cards().forEach((card) => card.classList.forEach((token) => {
        if (token.startsWith(key + '-')) values.add(token.slice(key.length + 1));
      }));
      while (select.options.length > 1) select.remove(1);
      [...values].sort().forEach((value) => {
        const option = document.createElement('option'); option.value = value; option.textContent = slugLabel(value); select.append(option);
      });
      if ([...select.options].some((option) => option.value === previous)) select.value = previous;
    });
  };
  const status = form.querySelector('[data-model-count]');
  const empty = document.createElement('p');
  empty.className = 'model-filter-empty';
  empty.setAttribute('role', 'status');
  empty.hidden = true;
  empty.textContent = 'No profiles match these filters. Try a broader search or clear the filters.';
  list.insertAdjacentElement('afterend', empty);
  const apply = () => {
    const all = cards();
    all.forEach((card, index) => { if (!card.dataset.directoryOrder) card.dataset.directoryOrder = String(index); });
    const query = search.value.trim().toLocaleLowerCase();
    const visible = all.filter((card) => {
      const name = (card.querySelector('.wp-block-post-title')?.textContent || '').trim().toLocaleLowerCase();
      if (query && !name.includes(query)) return false;
      return filterOptions.every(([key]) => {
        const value = form.querySelector('select[name="' + key + '"]')?.value || '';
        return !value || card.classList.contains(key + '-' + value);
      });
    });
    all.forEach((card) => { card.hidden = !visible.includes(card); });
    const mode = sort.value;
    visible.sort((a,b) => {
      if (mode === 'name-asc' || mode === 'name-desc') {
        const an = (a.querySelector('.wp-block-post-title')?.textContent || '').trim();
        const bn = (b.querySelector('.wp-block-post-title')?.textContent || '').trim();
        return an.localeCompare(bn) * (mode === 'name-asc' ? 1 : -1);
      }
      return Number(a.dataset.directoryOrder) - Number(b.dataset.directoryOrder);
    }).forEach((card) => list.append(card));
    if (status) status.textContent = visible.length + ' of ' + all.length + ' profiles shown';
    empty.hidden = visible.length > 0;
  };
  const refresh = () => { populateOptions(); form.hidden = false; apply(); };
  form.addEventListener('submit', (event) => { event.preventDefault(); apply(); });
  search.addEventListener('input', apply);
  sort.addEventListener('change', apply);
  filterOptions.forEach(([key]) => form.querySelector('select[name="' + key + '"]')?.addEventListener('change', apply));
  form.addEventListener('reset', () => window.requestAnimationFrame(() => { sort.value = 'recommended'; apply(); }));
  window.addEventListener('velora:profiles-updated', refresh);
  refresh();
})();
