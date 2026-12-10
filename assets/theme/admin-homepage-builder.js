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
  const receivePreviewEdit=(data)=>{
    if(!data||data.type!=='velora-homepage-preview-edit')return;
    const id=String(data.blockId||'');const editField=String(data.field||'');
    if(!/^\\d+$/.test(id)||typeof data.value!=='string'||data.value.length>20000)return;
    const row=table.querySelector('[data-home-block-row][data-block-id="'+id+'"]');
    const editor=row&&row.querySelector('form.admin-form');if(!editor)return;
    if(['title','eyebrow','body','button_label'].includes(editField)){
      const input=editor.querySelector('[name="'+editField+'"]');if(!input)return;
      input.value=data.value;input.dispatchEvent(new Event('input',{bubbles:true}));
    }else{
      const cardMatch=/^card_(title|body)_(\\d+)$/.exec(editField);if(!cardMatch)return;
      const index=Number(cardMatch[2]);if(!Number.isInteger(index)||index<0||index>7)return;
      const textarea=editor.querySelector('[name="content_data"]');if(!textarea)return;
      let contentData={};try{contentData=JSON.parse(textarea.value||'{}');}catch(_){return;}
      if(!contentData||typeof contentData!=='object'||Array.isArray(contentData)||!Array.isArray(contentData.cards)||!contentData.cards[index])return;
      const key=cardMatch[1]==='title'?'title':'body';contentData.cards[index][key]=data.value;
      const cardControl=editor.querySelectorAll('.admin-visual-card')[index]?.querySelector('[data-card-field="'+key+'"]');
      if(cardControl){cardControl.value=data.value;cardControl.dispatchEvent(new Event('input',{bubbles:true}));}
      else textarea.value=JSON.stringify(contentData);
    }
    row.classList.add('admin-preview-edited');
    announce('Preview edit received for section '+id+'. Save the highlighted section form to record a revision.');
  };
  window.addEventListener('message',(event)=>{
    if(event.origin!==location.origin||!event.data||event.source===window)return;
    receivePreviewEdit(event.data);
  });
  if('BroadcastChannel' in window){
    try{const channel=new BroadcastChannel('velora-homepage-preview');channel.addEventListener('message',event=>receivePreviewEdit(event.data));}catch(_){}
  }

})();