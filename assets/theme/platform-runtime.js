(() => {
  'use strict';
  if (window.__veloraPlatformRuntimeInitialized) return;
  window.__veloraPlatformRuntimeInitialized = true;
  const h = (tag, className, value) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (value !== undefined && value !== null) node.textContent = String(value);
    return node;
  };
  const safePath = (value) => typeof value === 'string' && ((/^\/(?!\/)[A-Za-z0-9._!$&'()*+,;=:@%/?#-]+$/.test(value) && !value.includes('..') && !value.includes('//')) || (/^https:\/\/[A-Za-z0-9.-]+(?::\d+)?(?:\/[^\s]*)?$/.test(value) && !value.includes('\\')));
  const mountProfileBadges = (card, profile, surface) => {
    if (!card || !profile) return;
    card.querySelectorAll('.velora-profile-badges[data-velora-dynamic-badges="true"]').forEach(node => node.remove());
    const badges = Array.isArray(profile.badges) ? profile.badges.slice(0, 8) : [];
    const selected = badges.filter(b => b && (surface === 'vip' ? b.show_on_vip : b.show_on_directory));
    const images = badges.filter(b => b && b.show_on_image);
    const symbols = { star: '★', crown: '♛', sparkle: '✦', heart: '♥', diamond: '◆' };
    const makeList = (items, overlay) => {
      if (!items.length) return null;
      const list = h('span', 'velora-profile-badges' + (overlay ? ' velora-profile-badges--overlay' : ''));
      list.dataset.veloraDynamicBadges = 'true';
      list.setAttribute('aria-label', 'Profile highlights');
      items.forEach(b => {
        const label = String(b.label || '').trim();
        if (!label) return;
        const style = ['gold','burgundy','ink','ivory','sage','silver'].includes(b.style_key) ? b.style_key : 'gold';
        const item = h('span', 'velora-profile-badge velora-profile-badge--' + style);
        if (symbols[b.icon_key]) item.append(h('span', 'velora-profile-badge__icon', symbols[b.icon_key]));
        item.append(document.createTextNode(label));
        list.append(item);
      });
      return list.childNodes.length ? list : null;
    };
    const image = card.querySelector('img');
    const imageHost = image && image.parentElement;
    const overlay = makeList(images, true);
    if (overlay && imageHost) {
      imageHost.classList.add('velora-badge-photo');
      imageHost.append(overlay);
    }
    const contentHost = card.querySelector('.wp-block-post-title') || card.querySelector('h3') || card;
    const inline = makeList(selected, false);
    if (inline && contentHost.parentElement) contentHost.parentElement.insertBefore(inline, contentHost.nextSibling);
  };
  const loadScript = (src) => new Promise((resolve) => {
    const script = document.createElement('script');
    script.src = src; script.defer = true; script.onload = resolve; script.onerror = resolve;
    document.head.append(script);
  });
  const style = document.createElement('link'); style.rel = 'stylesheet'; style.href = '/assets/theme/platform.css?v=20261211-header-nav-fix'; document.head.append(style);
  loadScript('/assets/theme/i18n.js');
  const analyticsConsent = () => { const match = document.cookie.match(/(?:^|; )velora_analytics_consent=(accepted|rejected)(?:;|$)/); return match ? match[1] : ''; };
  const setAnalyticsConsent = (value) => { document.cookie = 'velora_analytics_consent=' + value + '; Max-Age=15552000; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : ''); };
  const sendAnalytics = (eventKey) => {
    if (analyticsConsent() !== 'accepted') return;
    const payload = JSON.stringify({ event_key: eventKey, route: location.pathname, locale: document.documentElement.lang || 'en' });
    try { if (navigator.sendBeacon) { navigator.sendBeacon('/analytics-event.php', new Blob([payload], { type: 'application/json' })); return; } } catch (_) {}
    try { fetch('/analytics-event.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload, keepalive: true, credentials: 'same-origin' }).catch(() => {}); } catch (_) {}
  };
  const showConsentBanner = () => {
    if (document.querySelector('.velora-consent-banner')) return;
    const banner = h('aside', 'velora-consent-banner'); banner.setAttribute('role', 'dialog'); banner.setAttribute('aria-labelledby', 'velora-consent-title');
    const copy = h('div', 'velora-consent-banner__copy'); const heading = h('strong', '', (window.veloraChromeI18n&&window.veloraChromeI18n.consent_heading)||'Your privacy choices'); heading.id = 'velora-consent-title';
    copy.append(heading, h('p', '', (window.veloraChromeI18n&&window.veloraChromeI18n.consent_copy)||'Allow anonymous, aggregate site analytics to help improve the website. We do not use analytics to build customer profiles. Essential site functions continue if you decline.'));
    const actions = h('div', 'velora-consent-banner__actions');
    const accept = h('button', 'velora-consent-banner__accept', (window.veloraChromeI18n&&window.veloraChromeI18n.consent_accept)||'Allow analytics'); accept.type = 'button'; accept.addEventListener('click', () => { setAnalyticsConsent('accepted'); banner.remove(); sendAnalytics('page_view'); });
    const reject = h('button', 'velora-consent-banner__reject', (window.veloraChromeI18n&&window.veloraChromeI18n.consent_reject)||'Reject analytics'); reject.type = 'button'; reject.addEventListener('click', () => { setAnalyticsConsent('rejected'); banner.remove(); });
    actions.append(accept, reject); banner.append(copy, actions); document.body.append(banner);
  };
  const installPrivacyChoices = () => {
    if (document.querySelector('.velora-privacy-choices')) return;
    const button = h('button', 'velora-privacy-choices', (window.veloraChromeI18n&&window.veloraChromeI18n.privacy_choices)||'Privacy choices'); button.type = 'button';
    button.addEventListener('click', () => { document.cookie = 'velora_analytics_consent=; Max-Age=0; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : ''); showConsentBanner(); });
    (document.querySelector('footer') || document.body).append(button);
  };
  installPrivacyChoices();
  if (!analyticsConsent()) showConsentBanner(); else if (analyticsConsent() === 'accepted') sendAnalytics('page_view');
  const formStarted = new WeakSet();
  const formEvent = (form) => { const type = form.querySelector('input[name="form_type"]')?.value; return ({ booking: 'booking_form_started', membership: 'membership_form_started', contact: 'contact_form_started' })[type] || null; };
  document.addEventListener('focusin', (event) => { const form = event.target.closest && event.target.closest('form'); if (!form || formStarted.has(form)) return; const key = formEvent(form); if (key) { formStarted.add(form); sendAnalytics(key); } });
  document.addEventListener('click', (event) => { const link = event.target.closest && event.target.closest('a[href]'); if (!link) return; const href = link.getAttribute('href') || ''; if (/^(?:tel:|mailto:)/i.test(href) || /(?:wa\.me|api\.whatsapp\.com)/i.test(href)) sendAnalytics('contact_click'); });

  const previewMode = new URLSearchParams(location.search).get('velora_preview') === '1';
  const routeLocaleMatch = location.pathname.match(/^\/([a-z]{2}(?:-[a-z]{2})?)(?=\/|$)/i);
  const structureLocale = routeLocaleMatch ? routeLocaleMatch[1] : (document.cookie.match(/(?:^|; )velora_locale=([^;]+)/)?.[1] ? decodeURIComponent(document.cookie.match(/(?:^|; )velora_locale=([^;]+)/)[1]) : (document.documentElement.lang || 'en'));
  fetch(previewMode ? '/admin/homepage-preview-data.php' : '/site-structure-data.php?lang=' + encodeURIComponent(structureLocale), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
    .then((r) => r.ok ? r.json() : Promise.reject())
    .then((data) => {
      const adminPreview = previewMode && data.preview === true;
      if (adminPreview) {
        document.body.classList.add('velora-homepage-preview-active');
        const banner = h('div', 'velora-homepage-preview-banner', 'ADMIN PREVIEW · Draft and published homepage sections · Not visible to visitors');
        banner.setAttribute('role', 'status');
        document.body.prepend(banner);
      }
      const main = document.querySelector('main') || document.querySelector('.wp-site-blocks');
      const isHomeRoute = location.pathname === '/' || location.pathname === '/index.php';
      if (isHomeRoute) {
        const vipSection = document.querySelector('.vip-models-section[data-vip-gated="true"]');
        const modelsSection = document.querySelector('#models[data-profile-catalogue-gated="true"]');
        if (vipSection || modelsSection) {
          const vipCards = vipSection ? Array.from(vipSection.querySelectorAll('.vip-model-card')) : [];
          const featuredGrid = modelsSection ? modelsSection.querySelector('.wp-block-post-template') : null;
          const modelCards = featuredGrid ? Array.from(featuredGrid.querySelectorAll(':scope > li[data-profile-slug]')) : [];
          const safeProfileImage = (profile) => profile && typeof profile.slug === 'string'
            && typeof profile.image === 'string'
            && /^\/profile-media\.php\?slug=[a-z0-9-]+&id=[1-9][0-9]*$/.test(profile.image)
            && profile.image.startsWith('/profile-media.php?slug=' + encodeURIComponent(profile.slug) + '&id=')
            && safePath(profile.image);
          const profileCataloguePromise = window.veloraProfilesPromise || (window.veloraProfilesPromise = fetch('/profiles-data.php', { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' }).then((response) => response.ok ? response.json() : Promise.reject(new Error('Profile catalogue unavailable'))));
          profileCataloguePromise.then((directory) => {
              if (!directory || directory.managed !== true || !Array.isArray(directory.profiles)) {
                throw new Error('Profile catalogue is not fully managed');
              }
              const safeProfiles = directory.profiles.filter(safeProfileImage);
              const vipProfiles = safeProfiles.filter((profile) => profile.vip)
                .sort((a, b) => (Number(a.vip_sort_order) || 0) - (Number(b.vip_sort_order) || 0));
              const approvedDirectory = new Map(safeProfiles.filter((profile) => profile.directory_visible).map((profile) => [profile.slug, profile]));

              if (vipSection) {
                const vipGrid = vipSection.querySelector('.vip-models-grid');
                const vipTemplate = vipCards[0] ? vipCards[0].cloneNode(true) : null;
                const vipBySlug = new Map();
                vipCards.forEach((card) => {
                  const link = card.querySelector('a[href*="/model/"]');
                  const match = link && link.getAttribute('href').match(/^\/model\/([a-z0-9-]+)\/?$/);
                  if (match) vipBySlug.set(match[1], card);
                });
                const renderedVip = [];
                vipProfiles.forEach((profile) => {
                  let card = vipBySlug.get(profile.slug);
                  if (card) card = card.cloneNode(true);
                  else if (vipTemplate) card = vipTemplate.cloneNode(true);
                  if (!card) return;
                  const link = card.querySelector('a[href*="/model/"]');
                  if (link) link.href = '/model/' + profile.slug + '/';
                  const image = card.querySelector('img');
                  if (image) { image.src = profile.image; image.alt = String(profile.alt || profile.name || 'Profile photograph'); }
                  const heading = card.querySelector('h3');
                  if (heading) heading.textContent = String(profile.name || heading.textContent);
                  mountProfileBadges(card, profile, 'vip');
                  renderedVip.push(card);
                });
                if (vipGrid) vipGrid.replaceChildren(...renderedVip);
                if (renderedVip.length) {
                  vipSection.removeAttribute('data-vip-gated');
                  vipSection.removeAttribute('style');
                  vipSection.hidden = false;
                } else {
                  vipSection.hidden = true;
                }
              }

              if (modelsSection && featuredGrid) {
                const cardTemplate = modelCards[0] || featuredGrid.querySelector(':scope > li');
                const existingBySlug = new Map();
                modelCards.forEach((card) => { const slug = String(card.dataset.profileSlug || ''); if (slug) existingBySlug.set(slug, card); });
                const renderableProfiles = Array.from(approvedDirectory.values()).filter((profile) => !profile.vip);
                const renderedCards = [];
                renderableProfiles.forEach((profile) => {
                  let card = existingBySlug.has(profile.slug) ? existingBySlug.get(profile.slug).cloneNode(true) : (cardTemplate ? cardTemplate.cloneNode(true) : null);
                  if (!card) return;
                  card.dataset.profileSlug = profile.slug;
                  const profileUrl = '/model/' + encodeURIComponent(profile.slug) + '/';
                  card.querySelectorAll('a[href*="/model/"]').forEach((link) => { link.href = profileUrl; });
                  const image = card.querySelector('img');
                  if (image) {
                    image.src = profile.image;
                    image.alt = String(profile.alt || profile.name || 'Profile photograph');
                    image.removeAttribute('srcset');
                    image.removeAttribute('sizes');
                    image.loading = 'lazy';
                    image.decoding = 'async';
                  }
                  const heading = card.querySelector('.wp-block-post-title');
                  if (heading) {
                    const headingLink = heading.querySelector('a');
                    if (headingLink) { headingLink.href = profileUrl; headingLink.textContent = String(profile.name || headingLink.textContent); }
                    else heading.textContent = String(profile.name || heading.textContent);
                  }
                  mountProfileBadges(card, profile, 'directory');
                  renderedCards.push(card);
                });
                featuredGrid.replaceChildren(...renderedCards);
                modelsSection.hidden = renderedCards.length === 0;
              }
            })
            .catch(() => {
              if (vipSection) vipSection.hidden = true;
              if (modelsSection) modelsSection.hidden = true;
            });
        }
      }
      if (isHomeRoute && main && Array.isArray(data.blocks) && data.blocks.length && !document.querySelector('[data-velora-home-builder]')) {
        const wrapper = h('div', 'velora-homepage-builder');
        wrapper.setAttribute('data-velora-home-builder', 'true');
        const makeEditable = (node, field) => {
          if (adminPreview) {
            node.contentEditable = 'true';
            node.dataset.editField = field;
            node.setAttribute('aria-label', 'Edit ' + field.replaceAll('_', ' '));
            node.title = 'Click to edit ' + field.replaceAll('_', ' ');
          }
          return node;
        };
        data.blocks.forEach((block) => {
          const section = h('section', 'velora-homepage-block velora-homepage-block--' + String(block.block_type || 'intro'));
          section.dataset.blockId = String(block.id || '');
          if (adminPreview) {
            section.classList.add('velora-homepage-block--preview');
            section.append(h('span', 'velora-homepage-preview-status', String(block.status || 'published').toUpperCase() + ' PREVIEW'));
          }
          let settings = {};
          try { const parsed = typeof block.content_data === 'string' ? JSON.parse(block.content_data) : block.content_data; if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) settings = parsed; } catch (_) {}
          const options = { layout: ['standard','wide','split','banner','cards'], alignment: ['left','center','right'], theme: ['light','dark','brand','muted'], background: ['none','surface','soft','brand','ink'], image_position: ['left','right','background'], body_width: ['narrow','normal','wide'] };
          Object.entries(options).forEach(([key, values]) => { if (values.includes(settings[key])) section.classList.add('velora-homepage-block--' + key + '-' + settings[key]); });
          if (settings.eyebrow_visible === false) section.classList.add('velora-homepage-block--hide-eyebrow');
          const content = h('div', 'velora-homepage-block__content');
          if (block.eyebrow) content.append(makeEditable(h('p', 'velora-homepage-eyebrow', block.eyebrow), 'eyebrow'));
          if (block.title) content.append(makeEditable(h('h2', '', block.title), 'title'));
          if (block.body) content.append(makeEditable(h('p', 'velora-homepage-block__body', block.body), 'body'));
          if (block.button_label && safePath(block.button_url)) { const link = makeEditable(h('a', 'velora-homepage-button', block.button_label), 'button_label'); link.href = block.button_url; if (adminPreview) link.addEventListener('click', (event) => event.preventDefault()); content.append(link); }
          if (settings.image_url && safePath(settings.image_url) && settings.image_alt) { const image = h('img', 'velora-homepage-block__image'); image.src = settings.image_url; image.alt = String(settings.image_alt); image.loading = 'lazy'; image.decoding = 'async'; const figure = h('figure', 'velora-homepage-block__media'); figure.append(image); section.append(figure); }
          if (Array.isArray(settings.cards)) { const cards = h('div', 'velora-homepage-cards'); settings.cards.slice(0,8).forEach((item) => { if (!item || typeof item !== 'object') return; const card = h('article','velora-homepage-card'); if(item.image_url && safePath(item.image_url) && item.image_alt){const image=h('img','','');image.src=item.image_url;image.alt=String(item.image_alt);image.loading='lazy';card.append(image);} if(item.title)card.append(makeEditable(h('h3','',item.title),'card_title_'+cards.childElementCount));if(item.body)card.append(makeEditable(h('p','',item.body),'card_body_'+cards.childElementCount));if(item.button_label&&safePath(item.url)){const link=makeEditable(h('a','velora-homepage-button',item.button_label),'card_button_label_'+cards.childElementCount);link.href=item.url;if(adminPreview)link.addEventListener('click',event=>event.preventDefault());card.append(link);}cards.append(card); }); if(cards.childElementCount)content.append(cards); }
          section.append(content);
          wrapper.append(section);
        });
        main.prepend(wrapper);
        if (adminPreview) {
          wrapper.addEventListener('input', (event) => {
            const target = event.target.closest && event.target.closest('[data-edit-field]');
            const section = target && target.closest('[data-block-id]');
            if (!target || !section || window.parent === window) return;
            window.parent.postMessage({ type: 'velora-homepage-preview-edit', blockId: section.dataset.blockId, field: target.dataset.editField, value: target.textContent }, location.origin);
          });
          window.dispatchEvent(new CustomEvent('velora-homepage-preview-ready', { detail: { count: data.blocks.length } }));
        }
      }
      const chrome = data.chrome && typeof data.chrome === 'object' ? data.chrome : {};
      const headerConfig = chrome.header || {};
      const footerConfig = chrome.footer || {};
      const chromeI18n = chrome.i18n || {};
      window.veloraChromeI18n = chromeI18n;
      const privacyButton = document.querySelector('.velora-privacy-choices');
      if (privacyButton) privacyButton.textContent = chromeI18n.privacy_choices || privacyButton.textContent;
      const consent = document.querySelector('.velora-consent-banner');
      if (consent) {
        const consentHeading = consent.querySelector('#velora-consent-title');
        const consentCopy = consent.querySelector('.velora-consent-banner__copy p');
        const consentAccept = consent.querySelector('.velora-consent-banner__accept');
        const consentReject = consent.querySelector('.velora-consent-banner__reject');
        if (consentHeading) consentHeading.textContent = chromeI18n.consent_heading || consentHeading.textContent;
        if (consentCopy) consentCopy.textContent = chromeI18n.consent_copy || consentCopy.textContent;
        if (consentAccept) consentAccept.textContent = chromeI18n.consent_accept || consentAccept.textContent;
        if (consentReject) consentReject.textContent = chromeI18n.consent_reject || consentReject.textContent;
      }
      const menus = Array.isArray(data.menus) ? data.menus : [];
      const menuFor = (key) => menus.filter((item) => item.menu_key === key && item.id);
      const menuMeta = (key) => menus.find((item) => item.menu_key === key);
      const footerColumnKeys = ['footer_column_1','footer_column_2','footer_column_3','footer_column_4'];
      const menuGroups = {
        primary: menuFor('primary'),
        mobile: menuFor('primary_mobile'),
        secondary: menuFor('header_secondary'),
        footer: menuFor('footer'),
        footerColumns: footerColumnKeys.map((key) => ({ key, name: String(menuMeta(key)?.menu_name || key.replaceAll('_',' ')), items: menuFor(key) })).filter((group) => group.items.length),
      };
      const buildTree = (source, parentId, depth = 0, seen = new Set()) => {
        const list = h('ul', 'velora-menu-list');
        if (depth > 4) return list;
        source.filter((item) => String(item.parent_id || '') === String(parentId || '')).forEach((item) => {
          if (seen.has(String(item.id)) || !safePath(item.url)) return;
          const nextSeen = new Set(seen); nextSeen.add(String(item.id));
          const li = h('li', 'velora-menu-item');
          const link = h('a', '', item.label); link.href = item.url;
          const current = location.pathname.replace(/\/$/, '') === new URL(item.url, location.origin).pathname.replace(/\/$/, '');
          if (current) link.setAttribute('aria-current', 'page');
          li.append(link);
          const children = source.filter((child) => String(child.parent_id || '') === String(item.id));
          if (children.length) {
            const details = h('details', 'velora-menu-children');
            const summary = h('summary', '', chromeI18n.more_label || 'More');
            summary.setAttribute('aria-label', 'More links under ' + String(item.label || 'this section'));
            details.append(summary, buildTree(source, item.id, depth + 1, nextSeen)); li.append(details);
          }
          list.append(li);
        });
        return list;
      };
      if (chrome.identity && typeof chrome.identity.favicon_url === 'string' && safePath(chrome.identity.favicon_url)) { let iconLink = document.querySelector('link[rel~="icon"]'); if (!iconLink) { iconLink = document.createElement('link'); iconLink.rel = 'icon'; document.head.append(iconLink); } iconLink.href = chrome.identity.favicon_url; }
      const privacyAddress = document.querySelector('[data-velora-privacy-address]');
      if (privacyAddress) {
        const privacyAddresses = chrome.identity && Array.isArray(chrome.identity.addresses) ? chrome.identity.addresses : [];
        const selectedAddress = privacyAddresses.find((address) => address && address.type === 'registered_office') || privacyAddresses.find((address) => address && address.type === 'business') || privacyAddresses[0];
        if (selectedAddress) {
          const parts = [selectedAddress.line1,selectedAddress.line2,selectedAddress.city,selectedAddress.region,selectedAddress.postal_code,selectedAddress.country].filter((part) => typeof part === 'string' && part.trim());
          if (parts.length) privacyAddress.textContent = parts.join(', ');
        }
      }
      const contactAddressSection = document.querySelector('[data-velora-business-addresses]');
      if (contactAddressSection) {
        const list = contactAddressSection.querySelector('[data-velora-business-address-list]');
        const contactAddresses = chrome.identity && Array.isArray(chrome.identity.addresses) ? chrome.identity.addresses : [];
        if (list) contactAddresses.forEach((address) => {
          if (!address || typeof address !== 'object') return;
          const parts = [address.line1,address.line2,address.city,address.region,address.postal_code,address.country].filter((part) => typeof part === 'string' && part.trim());
          if (!parts.length) return;
          const card = h('article', 'velora-contact-address');
          card.append(h('h3', '', String(address.label || 'Business location')), h('p', '', parts.join(', ')));
          if (typeof address.map_url === 'string' && address.map_url) { try { const map = new URL(address.map_url); if (map.protocol === 'https:' && !map.username && !map.password) { const link = h('a', 'velora-contact-address__map', 'Open map'); link.href = map.href; link.target = '_blank'; link.rel = 'noopener noreferrer'; card.append(link); } } catch (_) {} }
          list.append(card);
        });
        if (list && list.childElementCount) contactAddressSection.hidden = false;
      }
      const header = document.querySelector('header');
      if (header) {
        const logo = header.querySelector('.site-brand-logo');
        if (logo) {
          if (typeof headerConfig.logo_url === 'string' && safePath(headerConfig.logo_url)) logo.src = headerConfig.logo_url;
          if (headerConfig.brand_alt) logo.alt = String(headerConfig.brand_alt);
          if (headerConfig.brand_alt) logo.alt = String(headerConfig.brand_alt);
        }
        const oldNav = header.querySelector('.wp-block-navigation');
        if (oldNav && (menuGroups.primary.length || menuGroups.mobile.length || menuGroups.secondary.length)) {
          const nav = h('nav', 'velora-site-navigation'); nav.setAttribute('aria-label', 'Primary navigation');
          const makeMenuIcon = () => { const icon = h('span', 'velora-menu-icon'); icon.setAttribute('aria-hidden', 'true'); icon.append(h('span'), h('span'), h('span')); return icon; };
          const toggle = h('button', 'velora-site-navigation__toggle'); toggle.type = 'button'; toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-controls', 'velora-primary-menu'); toggle.setAttribute('aria-label', chromeI18n.menu_label || 'Open menu'); toggle.append(makeMenuIcon(), h('span', 'velora-menu-label', chromeI18n.menu_label || 'Menu'));
          const panel = h('div', 'velora-site-navigation__panel'); panel.id = 'velora-primary-menu'; panel.hidden = window.matchMedia('(max-width: 900px)').matches;
          const closeButton = h('button', 'velora-site-navigation__close'); closeButton.type = 'button'; closeButton.setAttribute('aria-label', chromeI18n.close_label || 'Close menu'); const closeIcon = makeMenuIcon(); closeIcon.classList.add('velora-menu-icon--close'); closeButton.append(closeIcon, h('span', '', chromeI18n.close_label || 'Close'));
          const desktopSource = menuGroups.primary.length ? menuGroups.primary : menuGroups.mobile;
          const mobileSource = menuGroups.mobile.length ? menuGroups.mobile : desktopSource;
          const primaryItems = desktopSource.filter((item) => headerConfig.show_member_login !== false || item.url !== '/login/');
          const mobileItems = mobileSource.filter((item) => headerConfig.show_member_login !== false || item.url !== '/login/');
          const desktopList = buildTree(primaryItems, null); desktopList.classList.add('velora-menu-list--desktop');
          const mobileList = buildTree(mobileItems, null); mobileList.classList.add('velora-menu-list--mobile');
          panel.append(closeButton, desktopList, mobileList);
          if (menuGroups.secondary.length) {
            const utility = h('div', 'velora-site-navigation__secondary');
            utility.setAttribute('aria-label', 'Utility navigation');
            utility.append(buildTree(menuGroups.secondary, null));
            panel.append(utility);
          }
          const memberAlreadyInMenu = primaryItems.some((item) => item.url === '/login/');
          const memberLink = headerConfig.show_member_login && !memberAlreadyInMenu ? h('a', 'velora-site-navigation__member', chromeI18n.member_login || 'Member Login') : null;
          if (memberLink) { memberLink.href = '/login/'; panel.append(memberLink); }
          const ctaLabel = String(chromeI18n.cta_label || headerConfig.cta_label || 'Make an Enquiry');
          const ctaUrl = safePath(headerConfig.cta_url) ? headerConfig.cta_url : '/contact/';
          const cta = h('a', 'velora-site-navigation__cta', ctaLabel); cta.href = ctaUrl; panel.append(cta);
          const closeMenu = () => { panel.hidden = true; toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-label', chromeI18n.menu_label || 'Open menu'); toggle.classList.remove('is-open'); document.body.classList.remove('velora-nav-open'); };
          const openMenu = () => { panel.hidden = false; toggle.setAttribute('aria-expanded', 'true'); toggle.setAttribute('aria-label', chromeI18n.close_label || 'Close menu'); toggle.classList.add('is-open'); document.body.classList.add('velora-nav-open'); closeButton.focus(); };
          nav.append(toggle, panel);
          toggle.addEventListener('click', () => { if (toggle.getAttribute('aria-expanded') === 'true') closeMenu(); else openMenu(); });
          closeButton.addEventListener('click', () => { closeMenu(); toggle.focus(); });
          nav.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !panel.hidden && window.matchMedia('(max-width: 900px)').matches) { event.preventDefault(); closeMenu(); toggle.focus(); return; } if (event.key === 'Tab' && !panel.hidden && window.matchMedia('(max-width: 900px)').matches) { const focusable = [...panel.querySelectorAll('a[href],button:not([disabled]),summary')].filter((item) => !item.hidden); if (!focusable.length) return; const first = focusable[0], last = focusable[focusable.length - 1]; if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); } else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); } } });
          panel.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => { if (window.matchMedia('(max-width: 900px)').matches) closeMenu(); }));
          window.addEventListener('resize', () => { if (!window.matchMedia('(max-width: 900px)').matches) { panel.hidden = false; toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-label', chromeI18n.menu_label || 'Open menu'); toggle.classList.remove('is-open'); document.body.classList.remove('velora-nav-open'); } else if (toggle.getAttribute('aria-expanded') !== 'true') { panel.hidden = true; } });
          oldNav.replaceWith(nav);
          let headerBar = nav.parentElement;
          while (headerBar && headerBar !== header && !(headerBar.classList.contains('wp-block-group') && headerBar.querySelector('.wp-block-site-title') && headerBar.contains(nav))) headerBar = headerBar.parentElement;
          if (!headerBar) headerBar = nav.closest('.wp-block-group');
          if (headerBar) {
            headerBar.classList.add('velora-header-bar');
            if (headerConfig.sticky) { headerBar.classList.add('velora-header-bar--sticky'); document.body.classList.add('velora-has-sticky-header'); }
            else document.body.classList.remove('velora-has-sticky-header');
            if (headerConfig.transparent_home && (location.pathname === '/' || location.pathname === '/index.php')) headerBar.classList.add('velora-header-bar--transparent');
          }
          if (headerConfig.tagline) {
            let tagline = header.querySelector('.velora-header-tagline');
            if (!tagline) { tagline = h('span', 'velora-header-tagline'); const brand = header.querySelector('.wp-block-site-title'); if (brand) brand.append(tagline); }
            tagline.textContent = String(headerConfig.tagline);
          }
        }
      }
      if (header && !document.querySelector('.velora-skip-link')) {
        const skip = h('a', 'velora-skip-link', chromeI18n.skip_to_content || 'Skip to content'); skip.href = '#main-content';
        const mainTarget = document.querySelector('main,[role="main"]');
        if (mainTarget && !mainTarget.id) mainTarget.id = 'main-content';
        document.body.prepend(skip);
      }
      const footer = document.querySelector('footer');
      if (footer) {
        const payment = footer.querySelector('.velora-payment-footer');
        const oldLinks = footer.querySelector('.velora-luxury-footer-links');
        if (oldLinks) {
          if (menuGroups.footerColumns.length) {
            const columns = h('div', 'velora-footer-columns');
            menuGroups.footerColumns.forEach((group) => {
              const section = h('section', 'velora-footer-columns__column');
              section.append(h('h3', '', group.name), buildTree(group.items, null));
              columns.append(section);
            });
            if (menuGroups.footer.length) {
              const legacyColumn = h('section', 'velora-footer-columns__column velora-footer-columns__column--legacy');
              legacyColumn.append(h('h3', '', 'Additional links'), buildTree(menuGroups.footer, null));
              columns.append(legacyColumn);
            }
            oldLinks.replaceChildren(columns);
          } else if (menuGroups.footer.length) {
            oldLinks.replaceChildren(buildTree(menuGroups.footer, null));
          }
        }
        let brandPanel = footer.querySelector('.velora-managed-footer');
        if (!brandPanel) {
          brandPanel = h('section', 'velora-managed-footer'); brandPanel.setAttribute('aria-label', 'Velora Privé information');
          const brand = h('div', 'velora-managed-footer__brand');
          if (footerConfig.brand_description) brand.append(h('p', '', footerConfig.brand_description));
          if (footerConfig.tagline) brand.append(h('p', 'velora-managed-footer__tagline', footerConfig.tagline));
          if (footerConfig.copyright_name) brand.append(h('p', 'velora-managed-footer__copyright', '© ' + new Date().getFullYear() + ' ' + footerConfig.copyright_name));
          brandPanel.append(brand);
          const contact = h('div', 'velora-managed-footer__contact');
          if (footerConfig.contact_email) { const a = h('a', '', footerConfig.contact_email); a.href = 'mailto:' + footerConfig.contact_email; contact.append(a); }
          if (footerConfig.telephone) { const a = h('a', '', footerConfig.telephone); a.href = 'tel:' + String(footerConfig.telephone).replace(/[^+0-9]/g, ''); contact.append(a); }
          [['whatsapp_url','WhatsApp'],['instagram_url','Instagram'],['facebook_url','Facebook'],['linkedin_url','LinkedIn']].forEach(([key,label]) => { if (!footerConfig[key]) return; try { const external = new URL(footerConfig[key]); if (external.protocol !== 'https:' || external.username || external.password) return; const a = h('a', '', label); a.href = external.href; a.rel = 'noopener noreferrer'; a.target = '_blank'; contact.append(a); } catch (_) {} });
          const publicAddresses = Array.isArray(footerConfig.addresses) ? footerConfig.addresses : (footerConfig.show_address && footerConfig.address && !String(footerConfig.address).includes('Calle Falsa 123') ? [{ label: '', line1: footerConfig.address }] : []);
          publicAddresses.forEach((address) => { if (!address || typeof address !== 'object') return; const parts = [address.line1,address.line2,address.city,address.region,address.postal_code,address.country].filter((part) => typeof part === 'string' && part.trim()); if (!parts.length) return; const item = h('p', 'velora-managed-footer__address'); if (address.label) item.append(h('strong', '', address.label + ': ')); item.append(document.createTextNode(parts.join(', '))); if (typeof address.map_url === 'string' && address.map_url) { try { const map = new URL(address.map_url); if (map.protocol === 'https:' && !map.username && !map.password) { const link = h('a', '', ' Map'); link.href = map.href; link.rel = 'noopener noreferrer'; link.target = '_blank'; item.append(link); } } catch (_) {} } contact.append(item); });
          if (contact.childNodes.length) brandPanel.append(contact);
          if (payment && payment.parentNode === footer) footer.insertBefore(brandPanel, payment); else footer.prepend(brandPanel);
        }
        const copyright = footer.querySelector('.velora-footer-copyright');
        if (copyright && footerConfig.copyright_name) copyright.textContent = '© ' + new Date().getFullYear() + ' ' + footerConfig.copyright_name;
        const privacyChoices = h('button', 'velora-privacy-choices', 'Privacy choices'); privacyChoices.type='button'; privacyChoices.addEventListener('click', () => { document.cookie='velora_analytics_consent=; Max-Age=0; Path=/; SameSite=Lax' + (location.protocol==='https:'?'; Secure':''); showConsentBanner(); }); if(!document.querySelector('.velora-privacy-choices'))footer.append(privacyChoices);
        const legal = footer.querySelector('.velora-footer-legal');
        if (legal) legal.textContent = footerConfig.show_address === false ? '' : (chromeI18n.footer_legal || ('Legal name: ' + String(footerConfig.copyright_name || 'Velora Privé') + ' · ' + String(footerConfig.address || '')));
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
        const close = h('button', 'velora-announcement__close', (window.veloraChromeI18n&&window.veloraChromeI18n.announcement_dismiss)||'Dismiss');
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
