(() => {
  'use strict';
  const create = (tag, attrs = {}, value = '') => {
    const node = document.createElement(tag);
    Object.entries(attrs).forEach(([key, val]) => {
      if (key === 'className') node.className = val;
      else if (key === 'text') node.textContent = val;
      else node.setAttribute(key, String(val));
    });
    if (value !== '') { if ('value' in node) node.value = value; else node.textContent = value; }
    return node;
  };
  const options = {
    layout: ['standard','wide','split','banner','cards'],
    alignment: ['left','center','right'],
    theme: ['light','dark','brand','muted'],
    background: ['none','surface','soft','brand','ink'],
    image_position: ['left','right','background'],
    body_width: ['narrow','normal','wide']
  };
  const fields = (data, textarea) => {
    const root = create('fieldset', { className: 'admin-visual-editor', 'data-visual-layout-editor': '' });
    const legend = create('legend', {}, 'Visual section design');
    root.append(legend);
    const grid = create('div', { className: 'admin-visual-grid' });
    const controls = {};
    Object.entries(options).forEach(([key, values]) => {
      const label = create('label', {}, key.replaceAll('_',' ').replace(/^./, c => c.toUpperCase()));
      const select = create('select', { 'data-layout-field': key });
      values.forEach(value => select.append(create('option', { value, text: value.replaceAll('_',' ') })));
      select.value = values.includes(data[key]) ? data[key] : (key === 'layout' ? 'standard' : key === 'alignment' ? 'left' : key === 'theme' ? 'light' : key === 'background' ? 'none' : key === 'image_position' ? 'right' : 'normal');
      label.append(select); grid.append(label); controls[key] = select;
    });
    [['image_url','Image path (same-site)','text'],['image_alt','Image alternative text','text']].forEach(([key, title, type]) => {
      const label = create('label', {}, title);
      const input = create('input', { type, maxlength: key === 'image_alt' ? 250 : 1000, 'data-layout-field': key });
      input.value = typeof data[key] === 'string' ? data[key] : '';
      label.append(input); grid.append(label); controls[key] = input;
    });
    const eyebrowLabel = create('label', { className: 'admin-inline-check' });
    const eyebrow = create('input', { type: 'checkbox', 'data-layout-field': 'eyebrow_visible' });
    eyebrow.checked = data.eyebrow_visible !== false;
    eyebrowLabel.append(eyebrow, document.createTextNode(' Show eyebrow')); grid.append(eyebrowLabel); controls.eyebrow_visible = eyebrow;
    root.append(grid);
    const cardsWrap = create('div', { className: 'admin-visual-cards' });
    const cardsHeading = create('div', { className: 'admin-visual-cards-heading' });
    cardsHeading.append(create('strong', { text: 'Section cards (up to 8)' }));
    const add = create('button', { type: 'button', className: 'admin-button admin-button--quiet', text: 'Add card' });
    cardsHeading.append(add); cardsWrap.append(cardsHeading);
    const cardRows = create('div', { className: 'admin-visual-card-list' });
    cardsWrap.append(cardRows); root.append(cardsWrap);
    const initialCards = Array.isArray(data.cards) ? data.cards.slice(0,8) : [];
    const addCard = (card = {}) => {
      if (cardRows.children.length >= 8) return;
      const article = create('fieldset', { className: 'admin-visual-card' });
      const legendCard = create('legend', {}, 'Card ' + (cardRows.children.length + 1));
      article.append(legendCard);
      const cardControls = {};
      [['title','Title',220],['body','Body',2000],['image_url','Image path',1000],['image_alt','Image alternative text',250],['url','Link path',500],['button_label','Button label',120]].forEach(([key,title,max]) => {
        const label = create('label', {}, title);
        const input = key === 'body' ? create('textarea', { rows: 2, maxlength: max, 'data-card-field': key }) : create('input', { type: 'text', maxlength: max, 'data-card-field': key });
        input.value = typeof card[key] === 'string' ? card[key] : '';
        label.append(input); article.append(label); cardControls[key] = input;
      });
      const remove = create('button', { type: 'button', className: 'admin-button admin-button--quiet', text: 'Remove card' });
      remove.addEventListener('click', () => { article.remove(); renumber(); sync(); });
      article.append(remove); cardRows.append(article); renumber(); sync();
    };
    const renumber = () => Array.from(cardRows.children).forEach((row, i) => { row.querySelector('legend').textContent = 'Card ' + (i + 1); });
    add.addEventListener('click', () => addCard());
    add.disabled = cardRows.children.length >= 8;
    const previewShell = create('section', { className: 'admin-visual-preview', 'aria-label': 'Responsive section preview' });
    const previewHead = create('div', { className: 'admin-visual-preview-head' });
    previewHead.append(create('strong', { text: 'Live preview' }));
    const viewport = create('select', { 'aria-label': 'Preview width' });
    [['desktop','Desktop'],['tablet','Tablet'],['mobile','Mobile']].forEach(([v,t]) => viewport.append(create('option', { value:v, text:t })));
    previewHead.append(viewport); previewShell.append(previewHead);
    const frame = create('div', { className: 'admin-visual-preview-frame' });
    const previewTitle = create('h3'); const previewBody = create('p'); const previewCards = create('div', { className: 'admin-visual-preview-cards' });
    frame.append(previewTitle, previewBody, previewCards); previewShell.append(frame); root.append(previewShell);
    viewport.addEventListener('change', () => { frame.dataset.viewport = viewport.value; });
    const getData = () => {
      const result = {};
      Object.entries(controls).forEach(([key, control]) => {
        if (key === 'eyebrow_visible') result[key] = control.checked;
        else if (control.value.trim() !== '') result[key] = control.value.trim();
      });
      const cards = Array.from(cardRows.children).map(row => {
        const card = {};
        row.querySelectorAll('[data-card-field]').forEach(input => { if (input.value.trim() !== '') card[input.dataset.cardField] = input.value.trim(); });
        return card;
      }).filter(card => Object.keys(card).length);
      if (cards.length) result.cards = cards;
      return result;
    };
    const titleInput = root.closest('form').querySelector('[name="title"]');
    const bodyInput = root.closest('form').querySelector('[name="body"]');
    const eyebrowInput = root.closest('form').querySelector('[name="eyebrow"]');
    const sync = () => {
      const result = getData();
      textarea.value = JSON.stringify(result);
      previewTitle.textContent = titleInput?.value || 'Your section heading';
      previewBody.textContent = bodyInput?.value || 'Your section copy will appear here.';
      previewCards.replaceChildren();
      (result.cards || []).forEach(card => {
        const item = create('article', { className: 'admin-visual-preview-card' });
        item.append(create('strong', { text: card.title || 'Card title' }), create('p', { text: card.body || 'Card description' }));
        previewCards.append(item);
      });
      frame.dataset.layout = result.layout || 'standard';
      frame.dataset.theme = result.theme || 'light';
      frame.dataset.alignment = result.alignment || 'left';
      frame.dataset.background = result.background || 'none';
      add.disabled = cardRows.children.length >= 8;
      root.dataset.eyebrow = eyebrowInput?.value || '';
    };
    initialCards.forEach(addCard);
    root.addEventListener('input', sync); root.addEventListener('change', sync);
    [titleInput, bodyInput, eyebrowInput].filter(Boolean).forEach(input => input.addEventListener('input', sync));
    return { root, sync };
  };
  document.querySelectorAll('textarea[name="content_data"]').forEach(textarea => {
    let data = {};
    try { const parsed = JSON.parse(textarea.value || '{}'); if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) data = parsed; } catch (_) {}
    const editor = fields(data, textarea);
    textarea.hidden = true;
    textarea.before(editor.root);
    const form = textarea.form;
    if (form) form.addEventListener('submit', () => editor.sync());
    editor.sync();
  });
})();