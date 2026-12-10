(() => {
 'use strict';
 window.addEventListener('message',event=>{
  if(event.origin!==location.origin||!event.data||event.data.type!=='velora-cms-page-preview-edit')return;
  if(Number(event.data.pageId)!==Number(new URLSearchParams(location.search).get('id')))return;
  const field=event.data.field;if(!['title','body'].includes(field)||typeof event.data.value!=='string')return;
  const input=document.querySelector('[name="'+field+'"]');if(!input)return;
  input.value=event.data.value;input.dispatchEvent(new Event('input',{bubbles:true}));
  const status=document.getElementById('page-preview-edit-status');if(status)status.textContent='Preview edit received. Save the page form to record a revision.';
 });
})();