(() => {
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

  const modelForm = document.querySelector('#model-filter');
  const modelList = document.querySelector('.wp-block-post-template');
  if (modelForm && modelList) {
    const cards = Array.from(modelList.children).filter((item) => item.matches('li'));
    const fields = [
      ['language', 'language-', 'Language'],
      ['gender', 'gender-', 'Gender'],
      ['service', 'service-', 'Service'],
    ];
    const selects = new Map();
    fields.forEach(([name, prefix, label]) => {
      const select = modelForm.elements.namedItem(name);
      if (!select) return;
      const values = new Set();
      cards.forEach((card) => card.classList.forEach((className) => {
        if (className.startsWith(prefix)) values.add(className.slice(prefix.length));
      }));
      Array.from(values).sort().forEach((value) => {
        const option = document.createElement('option');
        option.value = value;
        option.textContent = value.replaceAll('-', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
        select.append(option);
      });
      select.setAttribute('aria-label', label);
      selects.set(name, prefix);
    });
    const count = modelForm.querySelector('[data-model-count]');
    const applyFilters = () => {
      let visible = 0;
      cards.forEach((card) => {
        const matches = Array.from(selects.entries()).every(([name, prefix]) => {
          const value = modelForm.elements.namedItem(name).value;
          return !value || card.classList.contains(prefix + value);
        });
        card.hidden = !matches;
        if (matches) visible += 1;
      });
      if (count) count.textContent = `Showing ${visible} of ${cards.length} profiles.`;
    };
    modelForm.hidden = false;
    modelForm.addEventListener('submit', (event) => { event.preventDefault(); applyFilters(); });
    modelForm.addEventListener('change', applyFilters);
    modelForm.addEventListener('reset', () => window.setTimeout(applyFilters, 0));
    applyFilters();
  }

  const status = new URLSearchParams(window.location.search).get('form_status');
  const messages = {
    sent: 'Thank you. Your message was sent for review.',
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
