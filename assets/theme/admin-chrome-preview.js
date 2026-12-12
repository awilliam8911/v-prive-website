(() => {
  'use strict';
  const form = document.querySelector('[data-chrome-form]');
  const preview = document.querySelector('[data-chrome-preview]');
  if (!form || !preview) return;
  const value = (name) => form.querySelector('[name="' + name + '"]')?.value || '';
  const checked = (name) => Boolean(form.querySelector('[name="' + name + '"]')?.checked);
  const text = (selector, next) => { const node = preview.querySelector(selector); if (node) node.textContent = next; };
  const refresh = () => {
    const brand = value('brand_alt') || 'Velora Privé';
    text('[data-preview-brand]', brand);
    text('[data-preview-cta]', value('cta_label') || 'Make an Enquiry');
    text('[data-preview-tagline]', value('header_tagline'));
    text('[data-preview-description]', value('brand_description'));
    text('[data-preview-footer-tagline]', value('footer_tagline'));
    text('[data-preview-copyright]', '© ' + new Date().getFullYear() + ' ' + (value('copyright_name') || 'Velora Privé'));
    const publicAddress = value('address').trim();
    text('[data-preview-address]', checked('show_address') ? (publicAddress || 'No approved public address configured') : '');
    text('[data-preview-email]', value('contact_email'));
    text('[data-preview-phone]', value('telephone'));
    const logo = preview.querySelector('[data-preview-logo]');
    const path = value('logo_url');
    if (logo) { if (path.startsWith('/') && !path.startsWith('//') && !path.includes('..')) { logo.src = path; logo.hidden = false; } else logo.hidden = true; }
    const size = document.querySelector('[data-chrome-preview-size]')?.value || 'desktop';
    preview.dataset.size = size;
  };
  form.addEventListener('input', refresh);
  form.addEventListener('change', refresh);
  document.querySelector('[data-chrome-preview-size]')?.addEventListener('change', refresh);
  refresh();
})();
