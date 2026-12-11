/* Progressive enhancement: accessible scroll motion, editorial polish and directory controls. */
(() => {
  'use strict';

  const motionPreference = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  const reduceMotion = () => Boolean(motionPreference && motionPreference.matches);
  const main = document.querySelector('main');

  if (main && !document.querySelector('.velora-skip-link')) {
    const skip = document.createElement('a');
    skip.className = 'velora-skip-link';
    skip.href = '#wp--skip-link--target';
    skip.textContent = 'Skip to content';
    document.body.prepend(skip);
    if (!main.id) main.id = 'wp--skip-link--target';
  }

  // Respect the visitor's operating-system motion preference for the homepage film.
  const heroVideo = document.querySelector('.site-header-hero video');
  if (heroVideo) {
    const pauseForPreference = () => {
      if (reduceMotion()) {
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

  // Scroll reveals are progressive: content remains visible if IntersectionObserver is unavailable.
  if (!reduceMotion() && 'IntersectionObserver' in window && main) {
    const revealTargets = main.querySelectorAll(
      ':scope > .wp-block-group:not(.site-header-hero), .vip-model-card, .velora-service-card, .locations-featured-card, .wp-block-query .wp-block-post-template > li, .velora-testimonial'
    );
    const revealObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { root: null, rootMargin: '0px 0px -48px 0px', threshold: 0.12 });
    revealTargets.forEach((element, index) => {
      if (element.closest('[hidden],.admin-body')) return;
      element.classList.add('velora-reveal');
      element.style.setProperty('--velora-reveal-delay', Math.min(index % 6, 5) * 55 + 'ms');
      revealObserver.observe(element);
    });
  }

  // Thin reading-progress indicator and a discreet back-to-top control.
  if (!document.querySelector('.velora-scroll-progress')) {
    const progress = document.createElement('div');
    progress.className = 'velora-scroll-progress';
    progress.setAttribute('aria-hidden', 'true');
    const bar = document.createElement('span');
    bar.className = 'velora-scroll-progress__bar';
    progress.append(bar);
    document.body.append(progress);

    const topButton = document.createElement('button');
    topButton.className = 'velora-back-to-top';
    topButton.type = 'button';
    topButton.setAttribute('aria-label', 'Back to top');
    topButton.title = 'Back to top';
    topButton.textContent = '↑';
    topButton.hidden = false;
    topButton.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: reduceMotion() ? 'auto' : 'smooth' });
    });
    document.body.append(topButton);

    const stickyHeaders = document.querySelectorAll('.velora-header-bar--sticky, header.is-sticky');
    let framePending = false;
    const updateScrollChrome = () => {
      const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
      const progressRatio = Math.min(1, Math.max(0, window.scrollY / maxScroll));
      bar.style.transform = 'scaleX(' + progressRatio + ')';
      const hasScrolled = window.scrollY > 28;
      stickyHeaders.forEach((header) => header.classList.toggle('is-scrolled', hasScrolled));
      topButton.classList.toggle('is-visible', window.scrollY > 600);
      framePending = false;
    };
    const scheduleScrollUpdate = () => {
      if (framePending) return;
      framePending = true;
      window.requestAnimationFrame(updateScrollChrome);
    };
    window.addEventListener('scroll', scheduleScrollUpdate, { passive: true });
    window.addEventListener('resize', scheduleScrollUpdate, { passive: true });
    updateScrollChrome();
  }

  // Directory filters are enhanced only when the SQL-backed catalogue and its filter form exist.
  const form = document.querySelector('#model-filter');
  const list = document.querySelector('.wp-block-query ul.wp-block-post-template');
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
    const option = document.createElement('option');
    option.value = value;
    option.textContent = label;
    sort.append(option);
  });
  sortLabel.append(sort);
  form.insertBefore(sortLabel, form.querySelector('.model-filter-advanced'));

  const cards = () => [...list.querySelectorAll(':scope > li')];
  const filterOptions = [['language','Language'],['gender','Gender'],['service','Service']];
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
        const option = document.createElement('option');
        option.value = value;
        option.textContent = slugLabel(value);
        select.append(option);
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
    all.forEach((card, index) => {
      if (!card.dataset.directoryOrder) card.dataset.directoryOrder = String(index);
    });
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
