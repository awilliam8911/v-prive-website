(() => {
  'use strict';
  const h = (tag, className, value) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (value !== undefined && value !== null) node.textContent = String(value);
    return node;
  };
  const safePath = (value) => typeof value === 'string' && (/^\/(?!\/)[A-Za-z0-9\/_-]*(?:\?[A-Za-z0-9_=&%-]*)?$/.test(value) || /^https:\/\/[A-Za-z0-9.-]+(?::\d+)?(?:\/[^\s]*)?$/.test(value));
  const loadScript = (src) => new Promise((resolve) => {
    const script = document.createElement('script');
    script.src = src; script.defer = true; script.onload = resolve; script.onerror = resolve;
    document.head.append(script);
  });
  const style = document.createElement('link'); style.rel = 'stylesheet'; style.href = '/assets/theme/platform.css?v=20261208-platform'; document.head.append(style);
  loadScript('/assets/theme/i18n.js');
  try { fetch('/analytics-event.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ route: location.pathname, locale: document.documentElement.lang || 'en' }), keepalive: true, credentials: 'same-origin' }).catch(() => {}); } catch (_) {}

  fetch('/site-structure-data.php', { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
    .then((r) => r.ok ? r.json() : Promise.reject())
    .then((data) => {
      const main = document.querySelector('main') || document.querySelector('.wp-site-blocks');
      if (main && Array.isArray(data.blocks) && data.blocks.length && !document.querySelector('[data-velora-home-builder]')) {
        const wrapper = h('div', 'velora-homepage-builder');
        wrapper.setAttribute('data-velora-home-builder', 'true');
        data.blocks.forEach((block) => {
          const section = h('section', 'velora-homepage-block velora-homepage-block--' + String(block.block_type || 'intro'));
          if (block.eyebrow) section.append(h('p', 'velora-homepage-eyebrow', block.eyebrow));
          if (block.title) section.append(h('h2', '', block.title));
          if (block.body) section.append(h('p', '', block.body));
          if (block.button_label && safePath(block.button_url)) {
            const link = h('a', 'velora-homepage-button', block.button_label);
            link.href = block.button_url; section.append(link);
          }
          wrapper.append(section);
        });
        main.prepend(wrapper);
      }
      if (Array.isArray(data.menus)) {
        const groups = new Map();
        data.menus.forEach((item) => {
          if (!safePath(item.url)) return;
          const key = item.menu_key === 'footer' ? 'footer' : 'primary';
          if (!groups.has(key)) groups.set(key, []);
          groups.get(key).push(item);
        });
        const primary = groups.get('primary') || [];
        if (primary.length) {
          let nav = document.querySelector('[data-velora-primary-menu]');
          if (!nav) {
            nav = h('nav', 'velora-managed-navigation');
            nav.setAttribute('aria-label', 'Additional site navigation');
            const list = h('ul', 'velora-managed-navigation__list');
            nav.append(list);
            const header = document.querySelector('header');
            if (header) header.append(nav);
          }
          const list = nav.querySelector('ul') || nav;
          const appendTree = (container, parentId, source) => source.filter((item) => String(item.parent_id || '') === String(parentId || '')).forEach((item) => {
            if ([...container.querySelectorAll(':scope > li > a')].some((a) => a.getAttribute('href') === item.url)) return;
            const li = h('li'); const a = h('a', '', item.label); a.href = item.url; li.append(a);
            const children = source.filter((child) => String(child.parent_id || '') === String(item.id));
            if (children.length) { const nested = h('ul'); li.append(nested); appendTree(nested, item.id, source); }
            container.append(li);
          });
          appendTree(list, null, primary);
        }
        const footerItems = groups.get('footer') || [];
        if (footerItems.length) {
          let footer = document.querySelector('[data-velora-footer-menu]');
          if (!footer) {
            const host = document.querySelector('footer');
            if (host) { footer = h('nav', 'velora-managed-footer-navigation'); footer.setAttribute('aria-label', 'Footer links'); host.append(footer); }
          }
          const appendFooterTree = (container, parentId) => footerItems.filter((item) => String(item.parent_id || '') === String(parentId || '')).forEach((item) => {
            if ([...container.querySelectorAll(':scope > a')].some((a) => a.getAttribute('href') === item.url)) return;
            const a = h('a', '', item.label); a.href = item.url; container.append(a);
            const children = footerItems.filter((child) => String(child.parent_id || '') === String(item.id));
            if (children.length) { const nested = h('div', 'velora-managed-footer-submenu'); appendFooterTree(nested, item.id); container.append(nested); }
          });
          if (footer) appendFooterTree(footer, null);
        }
      }
    }).catch(() => {});

  fetch('/announcements-data.php', { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
    .then((r) => r.ok ? r.json() : Promise.reject())
    .then((data) => {
      const item = Array.isArray(data.announcements) ? data.announcements[0] : null;
      if (!item || !item.title || !item.body) return;
      try { if (sessionStorage.getItem('velora-announcement-' + item.announcement_key) === 'dismissed') return; } catch (_) {}
      const banner = h('aside', 'velora-announcement');
      banner.setAttribute('role', 'status');
      banner.append(h('strong', '', item.title), h('span', '', item.body));
      if (item.action_label && safePath(item.action_url)) {
        const link = h('a', '', item.action_label); link.href = item.action_url; banner.append(link);
      }
      if (Number(item.dismissible) === 1) {
        const close = h('button', 'velora-announcement__close', 'Dismiss');
        close.type = 'button';
        close.addEventListener('click', () => {
          try { sessionStorage.setItem('velora-announcement-' + item.announcement_key, 'dismissed'); } catch (_) {}
          banner.remove();
        });
        banner.append(close);
      }
      (document.querySelector('main') || document.body).prepend(banner);
    }).catch(() => {});

  let testimonialHost = document.querySelector('[data-velora-testimonials]');
  if (!testimonialHost) { const main = document.querySelector('main') || document.querySelector('.wp-site-blocks'); if (main) { testimonialHost = h('section', 'velora-testimonials'); testimonialHost.setAttribute('data-velora-testimonials', 'true'); main.append(testimonialHost); } }
  if (testimonialHost) fetch('/testimonials-data.php', { headers: { Accept: 'application/json' } })
    .then((r) => r.ok ? r.json() : Promise.reject())
    .then((data) => {
      const items = data.testimonials || [];
      if (!items.length) { testimonialHost.remove(); return; }
      testimonialHost.append(h('h2', '', 'Kind words'));
      items.forEach((item) => {
        const card = h('blockquote', 'velora-testimonial');
        card.append(h('p', '', item.quote_text));
        if (item.display_name) card.append(h('cite', '', item.display_name));
        testimonialHost.append(card);
      });
    }).catch(() => {});
})();
