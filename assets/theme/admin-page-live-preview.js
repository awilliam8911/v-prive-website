(() => {
 'use strict';
 const frame=document.getElementById('velora-cms-page-preview'),status=document.getElementById('page-preview-status'),id=Number(window.veloraPagePreviewId||0);
 if(!frame||!status||!Number.isInteger(id)||id<1)return;
 const el=(doc,tag,cls,text)=>{const n=doc.createElement(tag);if(cls)n.className=cls;if(text!==undefined)n.textContent=String(text);return n;};
 const safePath=value=>typeof value==='string'&&/^\/(?!\/)[A-Za-z0-9/_.-]+$/.test(value)&&!value.includes('..');
 const editable=(doc,tag,field,text)=>{const n=el(doc,tag,'cms-preview-editable',text||'');n.contentEditable='true';n.dataset.editField=field;n.setAttribute('aria-label','Edit '+field);return n;};
 const render=(doc,payload)=>{
  const main=doc.querySelector('main')||doc.querySelector('#main')||doc.body;const article=el(doc,'article','cms-content-page');
  article.append(editable(doc,'h1','title',payload.page.title));
  if(payload.page.body)article.append(editable(doc,'div','cms-content-body body',payload.page.body));
  (payload.sections||[]).forEach(section=>{
   if(!Number(section.is_visible))return;let data={};try{data=JSON.parse(section.content_data||'{}');}catch(_){return;}if(!data||typeof data!=='object'||Array.isArray(data))return;
   const wrap=el(doc,'section','cms-content-section');wrap.dataset.sectionId=String(section.id);
   const type=section.section_type;
   if((type==='heading'||type==='paragraph')&&typeof data.text==='string')wrap.append(el(doc,type==='heading'?'h2':'p','',data.text));
   else if((type==='callout'||type==='quote')&&typeof data.text==='string'){const q=el(doc,type==='quote'?'blockquote':'aside','',data.text);wrap.append(q);}
   else if(type==='list'&&Array.isArray(data.items)){const ul=el(doc,'ul','');data.items.slice(0,30).forEach(item=>{if(typeof item==='string')ul.append(el(doc,'li','',item));});wrap.append(ul);}
   else if(type==='button'&&typeof data.text==='string'&&safePath(data.url)){const a=el(doc,'a','',data.text);a.href=data.url;wrap.append(a);}
   else if(type==='two_column'){const grid=el(doc,'div','cms-two-column');grid.append(el(doc,'div','',data.left_text||''),el(doc,'div','',data.right_text||''));wrap.append(grid);}
   else if(type==='cards'&&Array.isArray(data.cards)){const grid=el(doc,'div','cms-card-grid');data.cards.slice(0,8).forEach(card=>{if(!card||typeof card!=='object')return;const c=el(doc,'article','cms-content-card');c.append(el(doc,'h3','',card.title||''),el(doc,'p','',card.body||''));grid.append(c);});wrap.append(grid);}
   if(wrap.childNodes.length)article.append(wrap);
  });
  main.replaceChildren(article);
  doc.addEventListener('input',event=>{const target=event.target.closest('[data-edit-field]');if(!target)return;const payload={type:'velora-cms-page-preview-edit',pageId:id,field:target.dataset.editField,value:target.textContent};try{if('BroadcastChannel' in window){const channel=new BroadcastChannel('velora-cms-page-preview-'+id);channel.postMessage(payload);channel.close();}}catch(_){}if(window.opener&&!window.opener.closed)window.opener.postMessage(payload,location.origin);});
 };
 frame.addEventListener('load',async()=>{try{const response=await fetch('/admin/page-preview-data.php?id='+encodeURIComponent(id),{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});if(!response.ok)throw new Error('Page preview data unavailable ('+response.status+').');const payload=await response.json();if(payload.preview!==true||!payload.page)throw new Error('Page preview response is invalid.');const doc=frame.contentDocument;if(!doc)throw new Error('Public site preview could not be accessed.');render(doc,payload);status.textContent='Rendered the saved CMS page in the real public site shell. Draft content is not public.';}catch(error){status.textContent=error.message||'Page preview could not be loaded.';}});
})();