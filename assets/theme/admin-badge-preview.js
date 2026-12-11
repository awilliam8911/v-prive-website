(() => {
  'use strict';
  const form = document.querySelector('[data-badge-preview-form]');
  const preview = document.getElementById('admin-badge-preview');
  if (!form || !preview) return;
  const symbols = { star: '★', crown: '♛', sparkle: '✦', heart: '♥', diamond: '◆' };
  const render = () => {
    const label = String(form.elements.label?.value || '').trim() || 'Sample badge';
    const style = ['gold','burgundy','ink','ivory','sage','silver'].includes(form.elements.style_key?.value) ? form.elements.style_key.value : 'gold';
    const icon = String(form.elements.icon_key?.value || 'none');
    preview.className = 'admin-badge-preview__badge admin-badge-preview__badge--' + style;
    preview.replaceChildren();
    if (symbols[icon]) {
      const mark = document.createElement('span');
      mark.setAttribute('aria-hidden', 'true');
      mark.textContent = symbols[icon];
      preview.append(mark, document.createTextNode(' '));
    }
    preview.append(document.createTextNode(label));
  };
  form.addEventListener('input', render);
  form.addEventListener('change', render);
  render();
  document.querySelectorAll('form[data-confirm-rollback]').forEach((form) => form.addEventListener('submit', (event) => {
    if (!window.confirm('Restore this revision? The current badge will remain in history.')) event.preventDefault();
  }));
})();
