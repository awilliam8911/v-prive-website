(() => {
  'use strict';
  const supported = new Set(['en','es','fr','de','it','pt','nl','ar','ru','ja','zh-CN','ko','hi']);
  const params = new URLSearchParams(location.search);
  const requested = params.get('lang');
  const stored = (() => { try { return sessionStorage.getItem('velora-locale'); } catch (_) { return null; } })();
  const locale = supported.has(requested) ? requested : (supported.has(stored) ? stored : (document.documentElement.lang || 'en'));
  if (!supported.has(locale)) return;
  if (requested && requested === locale) {
    try { sessionStorage.setItem('velora-locale', locale); } catch (_) {}
    document.cookie = 'velora_locale=' + encodeURIComponent(locale) + '; Path=/; Max-Age=2592000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
  }
  fetch('/translation-data.php?lang=' + encodeURIComponent(locale), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
    .then((response) => response.ok ? response.json() : Promise.reject(new Error('Translation catalog unavailable')))
    .then((payload) => {
      if (!payload || !payload.translations) return;
      document.documentElement.lang = payload.locale || locale;
      document.documentElement.dir = ['ar','he','fa','ur'].includes(payload.locale) ? 'rtl' : 'ltr';
      const translate = (root) => {
        root.querySelectorAll('[data-i18n]').forEach((node) => {
          const value = payload.translations[node.getAttribute('data-i18n')];
          if (typeof value === 'string') node.textContent = value;
        });
        root.querySelectorAll('[data-i18n-attr]').forEach((node) => {
          const spec = (node.getAttribute('data-i18n-attr') || '').split(':');
          if (spec.length !== 2 || !['title','placeholder','aria-label','alt'].includes(spec[0])) return;
          const value = payload.translations[spec[1]];
          if (typeof value === 'string') node.setAttribute(spec[0], value);
        });
      };
      translate(document);
      const names = { en: 'English', es: 'Español', fr: 'Français', de: 'Deutsch', it: 'Italiano', pt: 'Português', nl: 'Nederlands', ar: 'العربية', ru: 'Русский', ja: '日本語', 'zh-CN': '中文（简体）', ko: '한국어', hi: 'हिन्दी' };
      const host = document.querySelector('header nav') || document.querySelector('header') || document.querySelector('nav');
      if (host && !host.querySelector('[data-velora-language-switcher]')) {
        const select = document.createElement('select');
        select.setAttribute('data-velora-language-switcher', 'true');
        select.setAttribute('aria-label', 'Select language');
        Object.keys(names).forEach((code) => {
          const option = document.createElement('option'); option.value = code; option.textContent = names[code];
          option.selected = code === payload.locale; select.append(option);
        });
        select.addEventListener('change', () => {
          const url = new URL(location.href); url.searchParams.set('lang', select.value); location.assign(url.toString());
        });
        host.append(select);
      }
      document.dispatchEvent(new CustomEvent('velora:translations-ready', { detail: { locale: payload.locale, translations: payload.translations } }));
    })
    .catch(() => {});
})();
