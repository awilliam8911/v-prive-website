(() => {
 'use strict';
 const pageId=Number(new URLSearchParams(location.search).get('id'));
 const receive=data=>{
  if(!data||data.type!=='velora-cms-page-preview-edit'||Number(data.pageId)!==pageId)return;
  const field=data.field;if(!['title','body'].includes(field)||typeof data.value!=='string'||data.value.length>100000)return;
  const input=document.querySelector('[name="'+field+'"]');if(!input)return;
  input.value=data.value;input.dispatchEvent(new Event('input',{bubbles:true}));
  const status=document.getElementById('page-preview-edit-status');if(status)status.textContent='Preview edit received. Save the page form to record a revision.';
 };
 window.addEventListener('message',event=>{if(event.origin===location.origin)receive(event.data);});
 if(Number.isInteger(pageId)&&pageId>0&&'BroadcastChannel' in window){try{const channel=new BroadcastChannel('velora-cms-page-preview-'+pageId);channel.addEventListener('message',event=>receive(event.data));}catch(_){}}
})();