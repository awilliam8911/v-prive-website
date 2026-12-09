(() => {
  'use strict';
  const table = document.querySelector('[data-home-block-table]');
  const form = document.querySelector('[data-home-block-reorder]');
  if (!table || !form || !table.tBodies.length) return;
  const body = table.tBodies[0];
  const field = form.querySelector('[name="ordered_ids"]');
  const status = document.querySelector('[data-home-block-order-status]');
  let dragged = null;
  const rows = () => Array.from(body.querySelectorAll('[data-home-block-row]'));
  const announce = (message) => { if (status) status.textContent = message; };
  const saveOrder = () => {
    if (field) field.value = JSON.stringify(rows().map((row) => Number(row.dataset.blockId)));
    form.requestSubmit();
  };
  body.addEventListener('click', (event) => {
    const up = event.target.closest('[data-move-up]');
    const down = event.target.closest('[data-move-down]');
    if (!up && !down) return;
    const row = event.target.closest('[data-home-block-row]');
    if (!row) return;
    if (up && row.previousElementSibling) body.insertBefore(row, row.previousElementSibling);
    if (down && row.nextElementSibling) body.insertBefore(row.nextElementSibling, row);
    saveOrder();
  });
  body.addEventListener('dragstart', (event) => {
    const row = event.target.closest('[data-home-block-row]');
    if (!row) return;
    dragged = row;
    row.classList.add('is-reordering');
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', row.dataset.blockId || '');
  });
  body.addEventListener('dragover', (event) => {
    if (!dragged) return;
    const target = event.target.closest('[data-home-block-row]');
    if (!target || target === dragged) return;
    event.preventDefault();
    const rect = target.getBoundingClientRect();
    const after = event.clientY > rect.top + rect.height / 2;
    body.insertBefore(dragged, after ? target.nextElementSibling : target);
  });
  body.addEventListener('drop', (event) => {
    if (!dragged) return;
    event.preventDefault();
    saveOrder();
  });
  body.addEventListener('dragend', () => {
    rows().forEach((row) => row.classList.remove('is-reordering'));
    dragged = null;
  });
  form.addEventListener('submit', () => {
    if (field && !field.value) field.value = JSON.stringify(rows().map((row) => Number(row.dataset.blockId)));
    announce('Saving the new homepage section order…');
  });
})();