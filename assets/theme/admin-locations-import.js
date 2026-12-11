(() => {
  const form = document.querySelector('[data-location-import-form]');
  if (!form) return;
  const button = form.querySelector('[data-location-import-button]');
  const status = form.querySelector('[data-location-import-status]');
  const payload = form.querySelector('[name="directory_data"]');
  form.addEventListener('submit', async event => {
    if (payload.value) return;
    event.preventDefault();
    button.disabled = true;
    status.textContent = 'Reading the existing directory…';
    try {
      const response = await fetch('/assets/data/locations.json', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      if (!response.ok) throw new Error('The current directory could not be loaded.');
      const data = await response.json();
      if (!Array.isArray(data.countries) || data.countries.length < 1 || data.countries.length > 300) throw new Error('The current directory has an invalid structure.');
      const names = new Intl.DisplayNames(['en'], { type: 'region' });
      const countryNameFallbacks = {
        AQ: 'Antarctica', BV: 'Bouvet Island', CC: 'Cocos (Keeling) Islands', RE: 'Réunion',
        CX: 'Christmas Island', EH: 'Western Sahara', HM: 'Heard Island and McDonald Islands',
        IO: 'British Indian Ocean Territory', KP: 'North Korea', PN: 'Pitcairn Islands',
        SH: 'Saint Helena, Ascension and Tristan da Cunha', TF: 'French Southern Territories',
        UM: 'United States Minor Outlying Islands', XK: 'Kosovo', YT: 'Mayotte'
      };
      const rows = data.countries.map(item => {
        const code = String(item.code || '').toUpperCase();
        const resolvedName = names.of(code);
        const name = (typeof item.name === 'string' && item.name.trim()) || countryNameFallbacks[code] || (resolvedName && resolvedName !== code ? resolvedName : '');
        if (!/^[A-Z]{2}$/.test(code) || !name || name === code) throw new Error('A country name could not be resolved for ' + code + '.');
        return { code, name, region: item.region, status: item.status, featured: !!item.featured };
      });
      payload.value = JSON.stringify(rows);
      status.textContent = 'Directory prepared (' + rows.length + ' countries). Submitting the one-time import…';
      form.submit();
    } catch (error) {
      status.textContent = error instanceof Error ? error.message : 'Import could not be prepared.';
      button.disabled = false;
    }
  });
})();
