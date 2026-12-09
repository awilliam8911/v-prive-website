(() => {
  'use strict';
  const params = new URLSearchParams(location.search);
  const pathMatch = location.pathname.match(/^\/([a-z]{2}(?:-[a-z]{2})?)(?=\/|$)/i);
  const pathLocale = pathMatch ? pathMatch[1] : '';
  const stored = (() => { try { return sessionStorage.getItem('velora-locale'); } catch (_) { return null; } })();
  const requested = params.get('lang') || pathLocale;
  const locale = requested || stored || document.documentElement.lang || 'en';
  fetch('/translation-data.php?lang=' + encodeURIComponent(locale), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
    .then((response) => response.ok ? response.json() : Promise.reject(new Error('Translation catalog unavailable')))
    .then((payload) => {
      if (!payload || !payload.translations) return;
      const activeLocale = payload.locale || locale;
      const defaultLocale = payload.defaultLocale || 'en';
      const languages = Array.isArray(payload.languages) ? payload.languages : [];
      const knownLocales = [...new Set([defaultLocale, ...languages.map((language) => language.locale)])];
      const stripLocale = (path) => {
        const match = path.match(/^\/([a-z]{2}(?:-[a-z]{2})?)(?=\/|$)/i);
        return match && knownLocales.some((item) => item.toLowerCase() === match[1].toLowerCase()) ? (path.slice(match[0].length) || '/') : path;
      };
      const cleanCurrentPath = stripLocale(location.pathname);
      const normalizedPath = activeLocale === defaultLocale ? cleanCurrentPath : '/' + activeLocale + (cleanCurrentPath === '/' ? '/' : cleanCurrentPath);
      const normalizedUrl = new URL(location.href);
      normalizedUrl.pathname = normalizedPath;
      normalizedUrl.searchParams.delete('lang');
      if (normalizedUrl.pathname !== location.pathname || normalizedUrl.search !== location.search) history.replaceState({}, '', normalizedUrl);
      try { sessionStorage.setItem('velora-locale', activeLocale); } catch (_) {}
      document.cookie = 'velora_locale=' + encodeURIComponent(activeLocale) + '; Path=/; Max-Age=2592000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
      document.documentElement.lang = activeLocale;
      document.documentElement.dir = ['ar','he','fa','ur'].includes(activeLocale.split('-')[0]) ? 'rtl' : 'ltr';
      const translate = (root) => {
        if (!root || !root.querySelectorAll) return;
        if (root.matches && root.matches('[data-i18n]')) {
          const value = payload.translations[root.getAttribute('data-i18n')]; if (typeof value === 'string') root.textContent = value;
        }
        root.querySelectorAll('[data-i18n]').forEach((node) => {
          const value = payload.translations[node.getAttribute('data-i18n')]; if (typeof value === 'string') node.textContent = value;
        });
        if (root.matches && root.matches('[data-i18n-attr]')) {
          const spec = (root.getAttribute('data-i18n-attr') || '').split(':');
          if (spec.length === 2 && ['title','placeholder','aria-label','alt'].includes(spec[0]) && typeof payload.translations[spec[1]] === 'string') root.setAttribute(spec[0], payload.translations[spec[1]]);
        }
        root.querySelectorAll('[data-i18n-attr]').forEach((node) => {
          const spec = (node.getAttribute('data-i18n-attr') || '').split(':');
          if (spec.length !== 2 || !['title','placeholder','aria-label','alt'].includes(spec[0])) return;
          const value = payload.translations[spec[1]]; if (typeof value === 'string') node.setAttribute(spec[0], value);
        });
      };
      const applyLocaleToLinks = (root) => {
        const anchors = [];
        if (root.matches && root.matches('a[href]')) anchors.push(root);
        if (root.querySelectorAll) anchors.push(...root.querySelectorAll('a[href]'));
        anchors.forEach((link) => {
          try {
            const url = new URL(link.getAttribute('href') || '', location.origin);
            if (url.origin !== location.origin || !['http:','https:'].includes(url.protocol)) return;
            if (/\.(?:php|xml|json|css|js|jpe?g|png|webp|svg|ico|pdf|woff2?|txt)$/i.test(url.pathname)) return;
            if (/^\/(?:admin|assets|velora-private|\.well-known)(?:\/|$)/i.test(url.pathname)) return;
            const clean = stripLocale(url.pathname);
            const target = activeLocale === defaultLocale ? clean : '/' + activeLocale + (clean === '/' ? '/' : clean);
            if (url.pathname !== target) { url.pathname = target; link.setAttribute('href', url.toString()); }
          } catch (_) {}
        });
      };
      translate(document);
      applyLocaleToLinks(document);
      const observer = new MutationObserver((mutations) => mutations.forEach((mutation) => {
        if (mutation.type === 'childList') mutation.addedNodes.forEach((node) => { translate(node); applyLocaleToLinks(node); });
        else if (mutation.type === 'attributes' && mutation.target.matches && mutation.target.matches('a[href]')) applyLocaleToLinks(mutation.target);
      }));
      if (document.body) observer.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['href'] });
      const host = document.querySelector('header nav') || document.querySelector('header') || document.querySelector('nav');
      if (payload.languageSelectorEnabled === true && languages.length > 1 && host && !host.querySelector('[data-velora-language-switcher]')) {
        const select = document.createElement('select'); select.setAttribute('data-velora-language-switcher','true'); select.setAttribute('aria-label','Select language');
        languages.forEach((language) => { const option=document.createElement('option');option.value=language.locale;option.textContent=language.language_name;option.selected=language.locale===activeLocale;select.append(option); });
        select.addEventListener('change', () => {
          const url=new URL(location.href);const clean=stripLocale(location.pathname);url.pathname=select.value===defaultLocale?clean:'/'+select.value+(clean==='/'?'/':clean);url.searchParams.delete('lang');location.assign(url.toString());
        });
        host.append(select);
      }
      document.dispatchEvent(new CustomEvent('velora:translations-ready',{detail:{locale:activeLocale,defaultLocale,translations:payload.translations}}));
    })
    .catch(() => {});
})();
