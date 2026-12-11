(() => {
  const names = new Intl.DisplayNames(['en'], { type: 'region' });
  const countryNameFallbacks = {
    AQ: 'Antarctica', BV: 'Bouvet Island', CC: 'Cocos (Keeling) Islands', RE: 'Réunion',
    CX: 'Christmas Island', EH: 'Western Sahara', HM: 'Heard Island and McDonald Islands',
    IO: 'British Indian Ocean Territory', KP: 'North Korea', PN: 'Pitcairn Islands',
    SH: 'Saint Helena, Ascension and Tristan da Cunha', TF: 'French Southern Territories',
    UM: 'United States Minor Outlying Islands', XK: 'Kosovo', YT: 'Mayotte'
  };
  const nameOf = code => countryNameFallbacks[String(code || '').toUpperCase()] || names.of(code) || code;
  // Use image flags so they render consistently on desktop systems without emoji flag fonts.
  const flagOf = code => {
    const normalized = String(code || '').toUpperCase();
    if (!/^[A-Z]{2}$/.test(normalized)) return '<span class="location-flag-fallback">⌖</span>';
    const fileCode = normalized.toLowerCase();
    return `<img src="https://flagcdn.com/w40/${fileCode}.png" width="40" height="30" alt="" aria-hidden="true" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'location-flag-fallback',textContent:'${normalized}'}))">`;
  };
  const slug = value => String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  const statusLabel = status => status;
  const fetchData = () => fetch('/locations-data.php', { headers: { Accept: 'application/json' } }).then(r => { if (!r.ok) throw new Error('Directory unavailable'); return r.json(); });
  const directory = document.querySelector('.locations-page');
  if (directory) fetchData().then(data => {
    const countries = Array.isArray(data.countries) ? data.countries.map(item => ({ ...item, name: typeof item.name === 'string' && item.name.trim() ? item.name : nameOf(item.code), cities: Array.isArray(item.cities) ? item.cities : [], profiles: Array.isArray(item.profiles) ? item.profiles : [] })).sort((a,b) => a.name.localeCompare(b.name)) : [];
    const grid = document.querySelector('#locations-grid'), search = document.querySelector('#locations-search'), result = document.querySelector('#locations-results'), count = document.querySelector('#locations-page-count');
    const tabs = [...document.querySelectorAll('.locations-region-tab')], buttons = [...document.querySelectorAll('.locations-page-button')];
    let region = 'All Regions', page = 1; const pageSize = 24;
    const render = () => {
      const term = search.value.trim().toLocaleLowerCase();
      const filtered = countries.filter(c => (region === 'All Regions' || c.region === region) && (!term || c.name.toLocaleLowerCase().includes(term) || c.code.toLowerCase().includes(term) || c.cities.some(city => String(city.name || '').toLocaleLowerCase().includes(term))));
      const pages = Math.max(1, Math.ceil(filtered.length / pageSize)); page = Math.min(page, pages);
      const shown = filtered.slice((page - 1) * pageSize, page * pageSize);
      grid.innerHTML = shown.length ? shown.map(c => {
        const cityNames = c.cities.map(city => escapeHtml(city.name) + ' (' + escapeHtml(city.status) + ')').join(', ');
        const cityMarkup = cityNames ? '<span class="location-city-list">Cities: ' + cityNames + '</span>' : '';
        const profiles = [...c.profiles, ...c.cities.flatMap(city => Array.isArray(city.profiles) ? city.profiles : [])];
        const uniqueProfiles = [...new Map(profiles.filter(profile => profile && profile.slug && profile.name).map(profile => [profile.slug, profile])).values()];
        const profileLinks = uniqueProfiles.map(profile => '<a href="/model/' + encodeURIComponent(profile.slug) + '/">' + escapeHtml(profile.name) + '</a>').join(', ');
        const profileMarkup = profileLinks ? '<span class="location-profile-links">Profiles: ' + profileLinks + '</span>' : '';
        return '<article class="location-card"><span class="location-flag" aria-hidden="true">' + flagOf(c.code) + '</span><div><span class="location-country">' + escapeHtml(c.name) + '</span><span class="location-region">' + escapeHtml(c.region) + '</span><span class="location-status location-status--' + slug(c.status) + '">' + escapeHtml(statusLabel(c.status)) + '</span>' + cityMarkup + profileMarkup + '</div></article>';
      }).join('') : '<p class="locations-empty">No countries match your search. Try a different name or region.</p>';
      result.textContent = `${filtered.length} ${filtered.length === 1 ? 'location' : 'locations'}${term ? ` matching “${search.value.trim()}”` : ''}`;
      count.textContent = `Page ${page} of ${pages}`;
      buttons[0].disabled = page <= 1; buttons[1].disabled = page >= pages;
    };
    search.addEventListener('input', () => { page = 1; render(); });
    tabs.forEach(tab => tab.addEventListener('click', () => { region = tab.dataset.region; page = 1; tabs.forEach(t => t.setAttribute('aria-pressed', String(t === tab))); render(); }));
    buttons[0].addEventListener('click', () => { page--; render(); }); buttons[1].addEventListener('click', () => { page++; render(); });
    render();
  }).catch(() => { const grid = document.querySelector('#locations-grid'); if (grid) grid.innerHTML = '<p class="locations-empty">The locations directory is temporarily unavailable. Please contact our team for current availability.</p>'; });
  const featured = document.querySelector('[data-featured-locations]');
  if (featured) fetchData().then(data => {
    const countries = (data.countries || []).filter(c => c.featured).slice(0, 8);
    featured.innerHTML = countries.map(c => `<div class="location-featured-card"><span class="location-flag" aria-hidden="true">${flagOf(c.code)}</span><span class="location-country">${escapeHtml(typeof c.name === 'string' && c.name.trim() ? c.name : nameOf(c.code))}</span><span class="location-status location-status--${slug(c.status)}">${escapeHtml(statusLabel(c.status))}</span></div>`).join('') || '<p class="locations-empty">Please contact us to discuss destinations.</p>';
  }).catch(() => { featured.innerHTML = '<p class="locations-empty">Please contact us to discuss destinations.</p>'; });
  function escapeHtml(value) { return String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char])); }
})();
