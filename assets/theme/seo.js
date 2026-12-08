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
      if (seo.title) document.title = seo.title;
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
