(() => {
  const uxStyle = document.createElement('link'); uxStyle.rel = 'stylesheet'; uxStyle.href = '/assets/theme/velora-ux.css?v=20261209-premium-ux'; document.head.append(uxStyle);
  const uxScript = document.createElement('script'); uxScript.src = '/assets/theme/velora-ux.js?v=20261209-premium-ux'; uxScript.defer = true; document.head.append(uxScript);
  // The original site appearance remains the default unless the Super Admin selects an alternate theme.
  fetch('/appearance-data.php', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
    .then((response) => response.ok ? response.json() : null)
    .then((payload) => {
      const theme = payload && ['discovery-noir', 'concierge-ivory'].includes(payload.theme) ? payload.theme : 'classic';
      if (theme === 'classic') {
        delete document.documentElement.dataset.veloraTheme;
        return;
      }
      const stylesheet = document.createElement('link');
      stylesheet.rel = 'stylesheet';
      stylesheet.href = '/assets/theme/themes.css?v=20261208-appearance';
      stylesheet.onload = () => { document.documentElement.dataset.veloraTheme = theme; };
      document.head.appendChild(stylesheet);
    })
    .catch(() => {
      // A failed settings request leaves the existing public design untouched.
    });

  // Payment options are preferences for private arrangements; this site does not process payments.
  document.querySelectorAll('.velora-payment-caption').forEach((caption) => {
    caption.textContent = 'Payment preferences are arranged privately.';
  });

  const toggleMenu = (nav, open) => {
    const panel = nav.querySelector('.wp-block-navigation__responsive-container');
    const opener = nav.querySelector('.wp-block-navigation__responsive-container-open');
    const closer = nav.querySelector('.wp-block-navigation__responsive-container-close');
    if (!panel) return;
    nav.classList.toggle('has-modal-open', open);
    nav.classList.toggle('is-menu-open', open);
    panel.classList.toggle('is-menu-open', open);
    panel.setAttribute('aria-hidden', String(!open));
    if (open) {
      panel.setAttribute('role', 'dialog');
      panel.setAttribute('aria-modal', 'true');
    } else {
      panel.removeAttribute('aria-modal');
    }
    opener?.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('menu-open', open);
    if (open) closer?.focus(); else opener?.focus();
  };

  document.querySelectorAll('.wp-block-navigation').forEach((nav) => {
    const panel = nav.querySelector('.wp-block-navigation__responsive-container');
    const opener = nav.querySelector('.wp-block-navigation__responsive-container-open');
    panel?.setAttribute('aria-hidden', 'true');
    opener?.setAttribute('aria-expanded', 'false');
    opener?.addEventListener('click', () => toggleMenu(nav, true));
    nav.querySelector('.wp-block-navigation__responsive-container-close')?.addEventListener('click', () => toggleMenu(nav, false));
    panel?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
      if (window.matchMedia('(max-width: 781px)').matches) toggleMenu(nav, false);
    }));
    panel?.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        event.preventDefault();
        toggleMenu(nav, false);
        return;
      }
      if (event.key !== 'Tab') return;
      const focusable = [...panel.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
      )].filter((element) => !element.hidden);
      if (!focusable.length) {
        event.preventDefault();
        panel.focus();
        return;
      }
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    });
  });

  const status = new URLSearchParams(window.location.search).get('form_status');
  const messages = {
    sent: 'Thank you. Your request has been received for review.',
    invalid: 'Please check your name, email address, and message, then try again.',
    unavailable: 'We could not send this request. Please try again later.',
    wait: 'Please wait a few seconds before sending another message.',
  };
  if (status && messages[status]) {
    const notice = document.createElement('p');
    notice.className = 'form-status';
    notice.setAttribute('role', 'status');
    notice.textContent = messages[status];
    (document.querySelector('main') || document.querySelector('.wp-site-blocks') || document.body).prepend(notice);
    const url = new URL(window.location.href);
    url.searchParams.delete('form_status');
    window.history.replaceState({}, '', url);
  }

  // Load tawk.to only after a visitor explicitly asks to open the chat.
  // This avoids setting the widget's cookies/storage during ordinary browsing.
  fetch('/assets/data/live-chat.json', { cache: 'no-store' })
    .then((response) => response.ok ? response.json() : Promise.reject())
    .then((config) => {
      const validId = (value) => typeof value === 'string' && /^[A-Za-z0-9_-]{6,64}$/.test(value);
      if (!config.enabled || !validId(config.propertyId) || !validId(config.widgetId)) return;

      const button = document.createElement('button');
      button.className = 'velora-chat-launcher';
      button.type = 'button';
      button.textContent = 'Start live chat';
      button.setAttribute('aria-describedby', 'velora-chat-privacy-note');
      const note = document.createElement('span');
      note.id = 'velora-chat-privacy-note';
      note.className = 'velora-chat-sr-only';
      note.textContent = 'Live chat is provided by tawk.to and may use cookies and browser storage. See our privacy notice.';
      document.body.append(button, note);

      button.addEventListener('click', () => {
        if (button.disabled) return;
        button.disabled = true;
        button.textContent = 'Connecting…';
        window.Tawk_API = window.Tawk_API || {};
        window.Tawk_API.onLoad = () => {
          if (typeof window.Tawk_API.maximize === 'function') window.Tawk_API.maximize();
          button.remove();
          note.remove();
        };
        window.Tawk_LoadStart = new Date();
        const script = document.createElement('script');
        script.async = true;
        script.src = `https://embed.tawk.to/${encodeURIComponent(config.propertyId)}/${encodeURIComponent(config.widgetId)}`;
        script.charset = 'UTF-8';
        script.setAttribute('crossorigin', '*');
        script.onerror = () => {
          button.disabled = false;
          button.textContent = 'Chat unavailable — try again';
          window.Tawk_API = undefined;
        };
        document.head.append(script);
      });
    })
    .catch(() => {});
})();


// Language links open Google's public website-translation view only after a visitor chooses a language.
(() => {
  const securePages = new Set(['/member-area.php', '/member-setup.php', '/member-auth.php', '/private-gallery.php', '/locations-admin.php']);
  const languages = [
    ['es', 'Español'], ['fr', 'Français'], ['de', 'Deutsch'], ['it', 'Italiano'],
    ['pt', 'Português'], ['nl', 'Nederlands'], ['ar', 'العربية'], ['ru', 'Русский'],
    ['ja', '日本語'], ['zh-CN', '中文（简体）'], ['ko', '한국어'], ['hi', 'हिन्दी']
  ];
  const sourceHost = () => {
    let host = location.hostname.toLowerCase();
    if (host.endsWith('.translate.goog')) {
      const encoded = host.slice(0, -'.translate.goog'.length);
      const marker = '\u0000';
      host = encoded.replace(/--/g, marker).replace(/-/g, '.').replaceAll(marker, '-');
    }
    if (!host || host === 'localhost' || host === '127.0.0.1' || host === '::1' || location.protocol === 'file:') return 'www.velorapriveag.com';
    return host;
  };
  const translatedUrl = (target) => {
    const host = sourceHost();
    if (target === 'en') return `https://${host}${location.pathname}`;
    const proxyHost = host.replace(/-/g, '--').replace(/\./g, '-') + '.translate.goog';
    const url = new URL(`https://${proxyHost}${location.pathname}`);
    url.searchParams.set('_x_tr_sl', 'auto');
    url.searchParams.set('_x_tr_tl', target);
    url.searchParams.set('_x_tr_hl', target);
    url.searchParams.set('_x_tr_pto', 'wapp');
    return url.href;
  };
  const mount = () => {
    if (securePages.has(location.pathname)) return;
    document.querySelectorAll('.wp-block-navigation').forEach(nav => {
      const list = nav.querySelector('.wp-block-navigation__container, ul.wp-block-navigation');
      if (!list || list.querySelector('.velora-language-item')) return;
      const item = document.createElement('li');
      item.className = 'wp-block-navigation-item velora-language-item';
      const details = document.createElement('details');
      details.className = 'velora-language-switcher';
      const summary = document.createElement('summary');
      summary.setAttribute('aria-label', 'Choose a language');
      summary.innerHTML = '<span>Language</span><span class="velora-language-caret" aria-hidden="true">⌄</span>';
      details.append(summary);
      const menu = document.createElement('div');
      menu.className = 'velora-language-menu';
      menu.setAttribute('aria-label', 'Translate this page');
      const heading = document.createElement('p');
      heading.className = 'velora-language-title';
      heading.textContent = 'Translate this page';
      menu.append(heading);
      const links = document.createElement('div');
      links.className = 'velora-language-links';
      [['en', 'English'], ...languages].forEach(([code, label]) => {
        const link = document.createElement('a');
        link.href = translatedUrl(code);
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.textContent = label;
        link.setAttribute('hreflang', code);
        links.append(link);
      });
      menu.append(links);
      const note = document.createElement('p');
      note.className = 'velora-language-note';
      note.textContent = 'Machine translation opens in a new tab. Please confirm important booking details with our team.';
      menu.append(note);
      details.append(menu);
      item.append(details);
      list.append(item);
    });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mount, { once: true });
  else mount();
})();


(() => {
  fetch('/seo-data.php', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
    .then(response => response.ok ? response.json() : Promise.reject(new Error('SEO metadata unavailable')))
    .then(data => {
      const seo = data && data.seo;
      if (!seo) return;
      const setMeta = (selector, attribute, value) => {
        if (!value) return;
        let element = document.querySelector(selector);
        if (!element) {
          element = document.createElement('meta');
          if (selector.includes('property=')) element.setAttribute('property', selector.match(/property="([^"]+)"/)[1]);
          else element.setAttribute('name', selector.match(/name="([^"]+)"/)[1]);
          document.head.append(element);
        }
        element.setAttribute(attribute, value);
      };
      if (seo.title) { document.title = seo.title; document.documentElement.dataset.seoManaged = 'true'; }
      setMeta('meta[name="description"]', 'content', seo.description);
      setMeta('meta[name="robots"]', 'content', seo.robots);
      setMeta('meta[property="og:title"]', 'content', seo.og_title);
      setMeta('meta[property="og:description"]', 'content', seo.og_description);
      setMeta('meta[property="og:image"]', 'content', seo.og_image);
      setMeta('meta[name="twitter:title"]', 'content', seo.og_title);
      setMeta('meta[name="twitter:description"]', 'content', seo.og_description);
      setMeta('meta[name="twitter:image"]', 'content', seo.og_image);
      if (seo.canonical) {
        let canonical = document.querySelector('link[rel="canonical"]');
        if (!canonical) { canonical = document.createElement('link'); canonical.rel = 'canonical'; document.head.append(canonical); }
        canonical.href = seo.canonical;
      }
    })
    .catch(() => {});
})();


(() => {
  const routePath = location.pathname.replace(/\/+$/, '/') || '/';
  const routeWithoutLocale = routePath.replace(/^\/[a-z]{2}(?:-[a-z]{2})?(?=\/)/i, '') || '/';
  const dedicatedPrefixes = ['/model/','/service/','/models/','/services/','/faq/','/booking/','/contact/','/login/','/register/','/member/','/locations/','/admin/'];
  if (dedicatedPrefixes.some((prefix) => routeWithoutLocale.startsWith(prefix))) {
    window.veloraPageDataReady = Promise.resolve(false);
    return;
  }
  const localeMatch = location.pathname.match(/^\/([a-z]{2}(?:-[a-z]{2})?)(?=\/|$)/i);
  const pageLocale = new URLSearchParams(location.search).get('lang') || (localeMatch ? localeMatch[1] : '') || (document.cookie.match(/(?:^|; )velora_locale=([^;]+)/)?.[1] ? decodeURIComponent(document.cookie.match(/(?:^|; )velora_locale=([^;]+)/)[1]) : '') || document.documentElement.lang || 'en';
  const routeQuery = '?route=' + encodeURIComponent(location.pathname) + '&lang=' + encodeURIComponent(pageLocale);
  window.veloraPageDataReady = fetch('/page-data.php' + routeQuery, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
    .then(response => response.ok ? response.json() : Promise.reject(new Error('CMS page unavailable')))
    .then(data => {
      const page = data && data.page;
      const main = document.querySelector('main');
      if (!page || !main || main.dataset.cmsRendered === 'true') return false;
      if (!document.documentElement.dataset.seoManaged && page.title) document.title = page.seo_title || page.title;
      if (!document.documentElement.dataset.seoManaged) {
        const setMeta = (name, value, property = false) => { if (!value) return; const selector = property ? 'meta[property="' + name + '"]' : 'meta[name="' + name + '"]'; let node = document.head.querySelector(selector); if (!node) { node = document.createElement('meta'); node.setAttribute(property ? 'property' : 'name', name); document.head.append(node); } node.setAttribute('content', value); };
        setMeta('description', page.seo_description || ''); setMeta('robots', page.robots || 'index,follow'); setMeta('og:title', page.og_title || page.seo_title || page.title, true); setMeta('og:description', page.og_description || page.seo_description || '', true); if (page.og_image) setMeta('og:image', page.og_image, true); if (page.canonical_url) setMeta('og:url', new URL(page.canonical_url, location.origin).href, true);
        document.head.querySelectorAll('link[data-cms-hreflang="true"]').forEach((node) => node.remove());
        if (page.alternates && typeof page.alternates === 'object') Object.entries(page.alternates).forEach(([locale, path]) => { if (typeof path !== 'string' || !path.startsWith('/') || path.startsWith('//')) return; const link=document.createElement('link');link.rel='alternate';link.hreflang=locale;link.href=new URL(path,location.origin).href;link.dataset.cmsHreflang='true';document.head.append(link); });
        if (page.canonical_url) { let canonical = document.head.querySelector('link[rel="canonical"]'); if (!canonical) { canonical = document.createElement('link'); canonical.rel = 'canonical'; document.head.append(canonical); } canonical.href = page.canonical_url; }
      }
      const article = document.createElement('article');
      article.className = 'cms-page';
      const heading = document.createElement('h1');
      heading.textContent = page.title || '';
      article.append(heading);
      if (typeof page.body === 'string' && page.body.trim()) {
        page.body.split(/\r?\n\s*\r?\n/).map(text => text.trim()).filter(Boolean).forEach(text => {
          const paragraph = document.createElement('p');
          paragraph.textContent = text;
          article.append(paragraph);
        });
      }
      (Array.isArray(page.sections) ? page.sections : []).forEach(section => {
        const wrapper = document.createElement('section');
        wrapper.className = 'cms-section cms-section--' + String(section.type || 'text');
        if (section.type === 'heading' || section.type === 'paragraph') {
          const element = document.createElement(section.type === 'heading' ? 'h2' : 'p');
          element.textContent = section.text || '';
          wrapper.append(element);
        } else if (section.type === 'list' && Array.isArray(section.items)) {
          const list = document.createElement('ul');
          section.items.forEach(item => { const li = document.createElement('li'); li.textContent = item; list.append(li); });
          wrapper.append(list);
        } else if (section.type === 'button') {
          const link = document.createElement('a');
          link.className = 'cms-button';
          link.href = section.url;
          link.textContent = section.text || '';
          wrapper.append(link);
        } else if (section.type === 'image') {
          const figure = document.createElement('figure');
          const img = document.createElement('img');
          img.src = section.src;
          img.alt = section.alt || '';
          img.loading = 'lazy';
          figure.append(img);
          wrapper.append(figure);
        } else if (section.type === 'callout') {
          const aside = document.createElement('aside'); aside.className = 'cms-callout'; const copy = document.createElement('p'); copy.textContent = section.text || ''; aside.append(copy); wrapper.append(aside);
        } else if (section.type === 'quote') {
          const quote = document.createElement('blockquote'); const copy = document.createElement('p'); copy.textContent = section.text || ''; quote.append(copy); if(section.attribution){const cite=document.createElement('cite');cite.textContent=section.attribution;quote.append(cite);} wrapper.append(quote);
        } else if (section.type === 'two_column') {
          const grid = document.createElement('div'); grid.className = 'cms-two-column'; const left=document.createElement('div');const right=document.createElement('div');left.textContent=section.left_text||'';right.textContent=section.right_text||'';grid.append(left,right);wrapper.append(grid);
        } else if (section.type === 'cards' && Array.isArray(section.cards)) {
          const grid=document.createElement('div');grid.className='cms-card-grid';section.cards.slice(0,8).forEach(item=>{if(!item||typeof item!=='object')return;const card=document.createElement('article');card.className='cms-content-card';const title=document.createElement('h3');title.textContent=item.title||'';card.append(title);if(item.body){const body=document.createElement('p');body.textContent=item.body;card.append(body);}if(item.url&&typeof item.url==='string'&&item.url.startsWith('/')&&!item.url.startsWith('//')){const link=document.createElement('a');link.href=item.url;link.textContent=item.button_label||'Learn more';card.append(link);}grid.append(card);});if(grid.childElementCount)wrapper.append(grid);
        }
        if (wrapper.childNodes.length) article.append(wrapper);
      });
      if (!article.childNodes.length) return false;
      main.replaceChildren(article);
      main.dataset.cmsRendered = 'true';
      return true;
    })
    .catch(() => false);
})();


// Static page rendering follows the CMS route renderer. On the homepage, keep both
// the editable CMS page and the protected profile-placement sections.
(() => {
  const path = window.location.pathname.replace(/\/+$/, '/') || '/';
  const routeWithoutLocale = path.replace(/^\/[a-z]{2}(?:-[a-z]{2})?(?=\/)/i, '') || '/';
  const blocked = ['/model/','/service/','/models/','/services/','/faq/','/booking/','/contact/','/login/','/register/','/member/','/locations/','/admin/'];
  if (blocked.some((prefix) => routeWithoutLocale.startsWith(prefix))) {
    window.veloraStaticPageReady = Promise.resolve(false);
    return;
  }
  const staticLocaleMatch = location.pathname.match(/^\/([a-z]{2}(?:-[a-z]{2})?)(?=\/|$)/i);
  const staticPageLocale = new URLSearchParams(location.search).get('lang') || (staticLocaleMatch ? staticLocaleMatch[1] : '') || (document.cookie.match(/(?:^|; )velora_locale=([^;]+)/)?.[1] ? decodeURIComponent(document.cookie.match(/(?:^|; )velora_locale=([^;]+)/)[1]) : '') || document.documentElement.lang || 'en';
  const staticRouteQuery = '?route=' + encodeURIComponent(location.pathname) + '&lang=' + encodeURIComponent(staticPageLocale);
  window.veloraStaticPageReady = Promise.resolve(window.veloraPageDataReady).then(() => fetch('/static-page-data.php' + staticRouteQuery, { credentials: 'same-origin', headers: { Accept: 'application/json' } }))
    .then((response) => response && response.ok ? response.json() : null)
    .then((payload) => {
      if (!payload || payload.managed !== true || typeof payload.html !== 'string') return false;
      const main = document.querySelector('main');
      if (!main) return false;
      if (main.dataset.cmsRendered === 'true') {
        const isHomeRoute = routeWithoutLocale === '/';
        if (isHomeRoute) {
          const template = document.createElement('template');
          template.innerHTML = payload.html;
          const models = template.content.querySelector('#models');
          const vip = template.content.querySelector('.vip-models-section');
          if (models) main.append(models);
          if (vip) main.append(vip);
        }
        return false;
      }
      main.innerHTML = payload.html;
      main.dataset.staticCmsManaged = 'true';
      return true;
    })
    .catch(() => false);
})();

// SQL-backed profile cards keep the directory, homepage VIP selection and related cards in sync.
(() => {
  const routeSlug = (href) => {
    try {
      const path = new URL(href, window.location.href).pathname.replace(/^\/[a-z]{2}(?:-[a-z]{2})?(?=\/)/i, '') || '/';
      const match = path.match(/^\/model\/([a-z0-9-]+)\/?$/i);
      return match ? match[1].toLowerCase() : '';
    } catch (_) { return ''; }
  };
  const createVipCard = () => {
    const article = document.createElement('article');
    article.className = 'vip-model-card';
    const imageLink = document.createElement('a');
    imageLink.className = 'vip-model-image';
    imageLink.href = '/model/';
    const image = document.createElement('img');
    image.loading = 'lazy';
    image.decoding = 'async';
    image.alt = '';
    const badge = document.createElement('span');
    badge.className = 'vip-model-badge';
    badge.textContent = 'VIP';
    imageLink.append(image, badge);
    const details = document.createElement('div');
    details.className = 'vip-model-details';
    const heading = document.createElement('h3');
    const intro = document.createElement('p');
    intro.textContent = 'Private introductions · By request';
    const link = document.createElement('a');
    link.className = 'vip-model-link';
    link.href = '/model/';
    link.append(document.createTextNode('View Profile '));
    const arrow = document.createElement('span');
    arrow.setAttribute('aria-hidden', 'true');
    arrow.textContent = '→';
    link.append(arrow);
    details.append(heading, intro, link);
    article.append(imageLink, details);
    return article;
  };
  const createDirectoryCard = () => {
    const item = document.createElement('li');
    item.className = 'wp-block-post model type-model status-publish hentry';
    const figure = document.createElement('figure');
    figure.className = 'wp-block-post-featured-image';
    const imageLink = document.createElement('a');
    imageLink.href = '/model/';
    const image = document.createElement('img');
    image.className = 'wp-post-image';
    image.loading = 'lazy';
    image.decoding = 'async';
    image.alt = '';
    imageLink.append(image);
    figure.append(imageLink);
    const heading = document.createElement('h2');
    heading.className = 'wp-block-post-title';
    const titleLink = document.createElement('a');
    titleLink.href = '/model/';
    heading.append(titleLink);
    const specs = document.createElement('div');
    specs.className = 'wp-block-group has-contrast-color has-text-color';
    item.append(figure, heading, specs);
    return item;
  };
  const updateCard = (card, profile, directoryCard = false) => {
    card.querySelectorAll('a[href]').forEach((link) => { link.href = '/model/' + profile.slug + '/'; });
    const heading = card.querySelector('.vip-model-details h3, .wp-block-post-title a, h2 a, h2, h3');
    if (heading) heading.textContent = profile.name;
    const image = card.querySelector('.vip-model-image img, figure img, img.wp-post-image, img');
    if (image && profile.image) {
      image.src = profile.image;
      image.removeAttribute('srcset');
      image.removeAttribute('sizes');
      image.alt = profile.alt || profile.name;
    } else if (image) {
      const figure = image.closest('figure');
      if (figure) figure.remove(); else image.remove();
    }
    if (directoryCard) {
      const attributes = profile.attributes || {};
      card.className = 'wp-block-post model type-model status-publish hentry' + (profile.image ? ' has-post-thumbnail' : '');
      const slugify = (value) => String(value).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
      ['gender','eyes','hair','language','service'].forEach((key) => {
        (Array.isArray(attributes[key]) ? attributes[key] : []).forEach((value) => {
          const token = slugify(value);
          if (token) card.classList.add(key + '-' + token);
        });
      });
      const specs = card.querySelector('.wp-block-group.has-contrast-color.has-text-color');
      if (specs) {
        specs.replaceChildren();
        ['age','height','weight'].forEach((key) => {
          const value = Array.isArray(attributes[key]) ? attributes[key][0] : '';
          if (!value) return;
          const match = String(value).trim().match(/^([0-9]+(?:\.[0-9]+)?)\s*(.*)$/);
          if (!match) return;
          if (specs.childElementCount) {
            const separator = document.createElement('p');
            separator.className = 'has-accent-3-color has-text-color has-link-color has-medium-font-size wp-elements-4 wp-block-paragraph';
            separator.textContent = '/';
            specs.appendChild(separator);
          }
          const field = document.createElement('div');
          field.className = 'is-display-inline-block is-acf-field has-text-align-left wp-block-mfb-meta-field-block';
          const number = document.createElement('div');
          number.className = 'value';
          number.textContent = match[1];
          const unit = document.createElement('div');
          unit.className = 'suffix';
          unit.textContent = match[2];
          field.append(number,unit);
          specs.appendChild(field);
        });
        if (!specs.childElementCount) specs.remove();
      }
    }
    const location = Array.isArray(profile.attributes?.location) ? profile.attributes.location[0] : '';
    card.dataset.location = String(location || '').trim();
    card.dataset.availability = String(profile.availability || '').trim();
    card.dataset.profileSlug = profile.slug;
    return card;
  };
  Promise.all([Promise.resolve(window.veloraPageDataReady),Promise.resolve(window.veloraStaticPageReady)]).then(() => fetch('/profiles-data.php', { credentials: 'same-origin', headers: { Accept: 'application/json' } }))
    .then((response) => response.ok ? response.json() : Promise.reject(new Error('Profile directory unavailable')))
    .then((payload) => {
      if (payload.managed !== true || !Array.isArray(payload.profiles)) return;
      const profiles = payload.profiles.filter((profile) => profile && /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(profile.slug || '') && profile.name);
      const bySlug = new Map(profiles.map((profile) => [profile.slug, profile]));

      const vipGrid = document.querySelector('.vip-models-grid');
      if (vipGrid) {
        const original = [...vipGrid.querySelectorAll('.vip-model-card')];
        const template = original[0] ? original[0].cloneNode(true) : createVipCard();
        const cardBySlug = new Map();
        original.forEach((card) => {
          const link = [...card.querySelectorAll('a[href]')].find((item) => routeSlug(item.getAttribute('href')));
          const slug = link ? routeSlug(link.getAttribute('href')) : '';
          if (slug) cardBySlug.set(slug, card);
        });
        const featured = profiles.filter((profile) => profile.featured);
        const cards = [];
        featured.forEach((profile) => {
          let card = cardBySlug.get(profile.slug);
          if (card) card = card.cloneNode(true);
          else if (template) card = template.cloneNode(true);
          if (card) cards.push(updateCard(card, profile));
        });
        vipGrid.replaceChildren(...cards);
        const section = vipGrid.closest('.vip-models-section');
        if (section) {
          section.hidden = cards.length === 0;
          if (cards.length) { section.removeAttribute('data-vip-gated'); section.style.removeProperty('visibility'); }
        }
      }

      const homepageList = document.querySelector('#models ul.wp-block-post-template');
      if (homepageList) {
        const original = [...homepageList.querySelectorAll(':scope > li')];
        const cardBySlug = new Map();
        original.forEach((card) => {
          const link = [...card.querySelectorAll('a[href]')].find((item) => routeSlug(item.getAttribute('href')));
          const slug = link ? routeSlug(link.getAttribute('href')) : '';
          if (slug) cardBySlug.set(slug, card);
        });
        const template = original[0] ? original[0].cloneNode(true) : createDirectoryCard();
        const selectedProfiles = profiles.filter((profile) => profile.homepage_featured);
        const cards = [];
        selectedProfiles.forEach((profile) => {
          let card = cardBySlug.get(profile.slug);
          if (card) card = card.cloneNode(true);
          else if (template) {
            card = template.cloneNode(true);
            card.className = 'wp-block-post model type-model status-publish hentry';
            card.querySelectorAll('.is-acf-field,.wp-block-mfb-meta-field-block').forEach((node) => node.remove());
          }
          if (card) cards.push(updateCard(card, profile, true));
        });
        homepageList.replaceChildren(...cards);
        homepageList.hidden = cards.length === 0;
        homepageList.dataset.sqlManaged = 'true';
        const homeSection = homepageList.closest('#models');
        if (homeSection) homeSection.hidden = cards.length === 0;
      }

      const directoryPath = window.location.pathname.replace(/\/+$/, '/') || '/';
      const isDirectory = (directoryPath.replace(/^\/[a-z]{2}(?:-[a-z]{2})?(?=\/)/i, '') || '/') === '/models/';
      if (isDirectory) {
        const list = document.querySelector('.wp-block-query ul.wp-block-post-template');
        if (list) {
          const original = [...list.querySelectorAll(':scope > li')];
          const cardBySlug = new Map();
          original.forEach((card) => {
            const link = [...card.querySelectorAll('a[href]')].find((item) => routeSlug(item.getAttribute('href')));
            const slug = link ? routeSlug(link.getAttribute('href')) : '';
            if (slug) cardBySlug.set(slug, card);
          });
          const template = original[0] ? original[0].cloneNode(true) : createDirectoryCard();
          const directoryProfiles = profiles.filter((profile) => profile.directory_visible);
          const cards = [];
          directoryProfiles.forEach((profile) => {
            let card = cardBySlug.get(profile.slug);
            if (card) card = card.cloneNode(true);
            else if (template) {
              card = template.cloneNode(true);
              card.className = 'wp-block-post model type-model status-publish hentry';
              card.querySelectorAll('.is-acf-field,.wp-block-mfb-meta-field-block').forEach((node) => node.remove());
            }
            if (card) cards.push(updateCard(card, profile, true));
          });
          list.replaceChildren(...cards);
          list.hidden = cards.length === 0;
          list.dataset.sqlManaged = 'true';
          window.dispatchEvent(new CustomEvent('velora:profiles-updated'));
        }
      } else {
        // Remove deleted/archived companions from related-profile lists without touching unrelated page links.
        document.querySelectorAll('a[href]').forEach((link) => {
          const slug = routeSlug(link.getAttribute('href'));
          if (!slug) return;
          if (link.closest('.vip-models-grid') || link.closest('.wp-block-post-template')) return;
          const item = link.closest('li');
          const profile = bySlug.get(slug);
          if (!profile) {
            if (item) item.remove();
          } else if (item && (item.classList.contains('model') || item.querySelector('figure img'))) {
            updateCard(item,profile);
          }
        });
      }
    })
    .catch(() => {
      const section = document.querySelector('.vip-models-section');
      if (section) section.hidden = true;
      const homeSection = document.querySelector('#models');
      if (homeSection) homeSection.hidden = true;
      if (window.location.pathname.replace(/\\/+$/, '/') === '/models/') {
        const directoryList = document.querySelector('.wp-block-query ul.wp-block-post-template');
        if (directoryList) directoryList.hidden = true;
      }
    });
})();


// SQL-backed service catalogue synchronization.
(() => {
  if (window.location.pathname.replace(/\/+$/, '/') !== '/services/') return;
  const routeSlug = (href) => {
    try {
      const parts = new URL(href, window.location.href).pathname.split('/').filter(Boolean);
      return parts.length === 2 && parts[0] === 'service' ? parts[1].toLowerCase() : '';
    } catch (_) { return ''; }
  };
  fetch('/services-data.php', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
    .then((response) => response.ok ? response.json() : Promise.reject(new Error('Service catalogue unavailable')))
    .then((payload) => {
      if (payload.managed !== true || !Array.isArray(payload.services)) return;
      const articles = [...document.querySelectorAll('main article')].filter((article) =>
        [...article.querySelectorAll('a[href]')].some((link) => routeSlug(link.getAttribute('href')))
      );
      const cardBySlug = new Map();
      articles.forEach((article) => {
        const link = [...article.querySelectorAll('a[href]')].find((item) => routeSlug(item.getAttribute('href')));
        const slug = link ? routeSlug(link.getAttribute('href')) : '';
        if (slug) cardBySlug.set(slug, article);
      });
      const templateArticle = articles[0] ? articles[0].cloneNode(true) : null;
      const templateColumn = articles[0] ? articles[0].parentElement.cloneNode(true) : null;
      const grid = articles[0] ? articles[0].parentElement.parentElement : null;
      const managedCards = [];
      payload.services.forEach((service) => {
        if (!service || !service.slug || !service.name) return;
        let article = cardBySlug.get(service.slug);
        let wrapper = null;
        if (article) {
          wrapper = article.parentElement;
          article = article.cloneNode(true);
        } else if (templateArticle && templateColumn) {
          wrapper = templateColumn.cloneNode(true);
          article = wrapper.querySelector('article');
          if (!article) article = templateArticle.cloneNode(true);
          else article.replaceWith(templateArticle.cloneNode(true)), article = wrapper.querySelector('article');
        }
        if (!article) return;
        article.querySelectorAll('a[href]').forEach((link) => { link.href = '/service/' + service.slug + '/'; });
        const heading = article.querySelector('h2,h3');
        if (heading) heading.textContent = service.name;
        const paragraph = article.querySelector('p');
        if (paragraph) paragraph.textContent = service.description || '';
        let image = article.querySelector('img');
        if (service.image_path) {
          if (!image) {
            const figure = document.createElement('figure');
            image = document.createElement('img');
            figure.appendChild(image);
            article.insertBefore(figure, article.firstChild);
          }
          image.src = service.image_path;
          image.alt = service.name;
          image.loading = 'lazy';
        } else if (image) {
          const figure = image.closest('figure');
          if (figure) figure.remove(); else image.remove();
        }
        article.dataset.serviceSlug = service.slug;
        if (wrapper && wrapper.querySelector('article') !== article) {
          const previous = wrapper.querySelector('article');
          if (previous) previous.replaceWith(article); else wrapper.appendChild(article);
        }
        managedCards.push({ wrapper, article, sort: Number(service.sort_order) || 0 });
      });
      const validSlugs = new Set(payload.services.map((service) => service.slug));
      articles.forEach((article) => {
        const link = [...article.querySelectorAll('a[href]')].find((item) => routeSlug(item.getAttribute('href')));
        const slug = link ? routeSlug(link.getAttribute('href')) : '';
        if (slug && !validSlugs.has(slug)) {
          const wrapper = article.parentElement;
          if (wrapper && wrapper.parentElement) wrapper.remove(); else article.remove();
        }
      });
      if (grid) managedCards.forEach((item) => { if (item.wrapper && !item.wrapper.parentElement) grid.appendChild(item.wrapper); });
      if (grid && managedCards.length && managedCards.every((item) => item.wrapper && item.wrapper.parentElement === grid)) {
        managedCards.sort((a, b) => a.sort - b.sort).forEach((item) => grid.appendChild(item.wrapper));
      }
    })
    .catch(() => {
      // Keep original static service cards if SQL data is not ready.
    });
})();


// Load the first-party localization, homepage builder, managed navigation and announcement runtime.
(() => { window.veloraPlatformReady = Promise.resolve(window.veloraStaticPageReady).then(() => new Promise((resolve) => { const script = document.createElement('script'); script.src = '/assets/theme/platform-runtime.js?v=20261210-profile-catalogue'; script.defer = true; script.onload = () => resolve(true); script.onerror = () => resolve(false); document.head.append(script); })); })();
