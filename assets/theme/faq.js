(() => {
  const list = document.querySelector('[data-faq-list]');
  if (!list) return;
  const locale = (document.documentElement.lang || 'en').slice(0, 2).toLowerCase();
  fetch('/faq-data.php?locale=' + encodeURIComponent(locale), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
    .then(response => response.ok ? response.json() : Promise.reject(new Error('FAQ unavailable')))
    .then(data => {
      if (!Array.isArray(data.faqs) || data.faqs.length === 0) return;
      const fragment = document.createDocumentFragment();
      data.faqs.forEach(item => {
        if (typeof item.question !== 'string' || typeof item.answer !== 'string') return;
        const details = document.createElement('details');
        details.className = 'wp-block-details';
        const summary = document.createElement('summary');
        summary.textContent = item.question;
        const answer = document.createElement('p');
        answer.textContent = item.answer;
        answer.style.whiteSpace = 'pre-wrap';
        details.append(summary, answer);
        fragment.append(details);
      });
      if (fragment.childNodes.length) list.replaceChildren(fragment);
    })
    .catch(() => {});
})();
