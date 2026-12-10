(() => {
 'use strict';
 const safePath=value=>typeof value==='string'&&/^\/(?!\/)[A-Za-z0-9/_.-]+$/.test(value)&&!value.includes('..');
 const make=(doc,tag,cls,text)=>{const n=doc.createElement(tag);if(cls)n.className=cls;if(text!==undefined)n.textContent=String(text);return n;};
 const editable=(doc,tag,field,value,enabled)=>{const n=make(doc,tag,'',value||'');if(enabled){n.contentEditable='true';n.dataset.editField=field;n.setAttribute('aria-label','Edit '+field.replace('_',' '));n.title='Click to edit '+field.replace('_',' ');}return n;};
 const render=(doc,blocks,options={})=>{
  const main=doc.querySelector('main')||doc.querySelector('#main');if(!main)return null;
  if(options.preview)doc.querySelectorAll('[data-homepage-blocks-root]').forEach(n=>n.remove());
  const root=make(doc,'div','velora-homepage-blocks');root.dataset.homepageBlocksRoot='true';root.dataset.preview=options.preview?'true':'false';
  if(options.preview)root.append(make(doc,'div','velora-homepage-blocks-preview-banner','ADMIN PREVIEW · Saved content only · Not public until published'));
  (Array.isArray(blocks)?blocks:[]).forEach(block=>{
   if(!block||typeof block!=='object')return;
   const section=make(doc,'section','velora-homepage-block velora-homepage-block--'+String(block.block_type||'intro').replace(/[^a-z0-9_-]/gi,''));
   section.dataset.blockId=String(block.id||'');
   let data={};try{const parsed=JSON.parse(block.content_data||'{}');if(parsed&&typeof parsed==='object'&&!Array.isArray(parsed))data=parsed;}catch(_){}
   const layouts=['standard','wide','split','banner','cards'];const themes=['light','dark','brand','muted'];
   section.dataset.layout=layouts.includes(data.layout)?data.layout:'standard';section.dataset.theme=themes.includes(data.theme)?data.theme:'light';section.dataset.alignment=['left','center','right'].includes(data.alignment)?data.alignment:'left';section.dataset.background=['none','surface','soft','brand','ink'].includes(data.background)?data.background:'none';section.dataset.imagePosition=['left','right','background'].includes(data.image_position)?data.image_position:'right';
   const inner=make(doc,'div','velora-homepage-block-inner');
   if(data.image_url&&safePath(data.image_url)){const image=make(doc,'img','velora-homepage-block-image');image.src=data.image_url;image.alt=String(data.image_alt||'');image.loading='lazy';inner.append(image);}
   if(block.eyebrow){const eyebrow=editable(doc,'p','eyebrow',block.eyebrow,options.editable);eyebrow.className='velora-homepage-block-eyebrow';inner.append(eyebrow);}
   inner.append(editable(doc,'h2','title',block.title,options.editable));
   if(block.body)inner.append(editable(doc,'p','body',block.body,options.editable));
   if(block.button_label&&safePath(block.button_url)){const a=make(doc,'a','velora-homepage-block-button',block.button_label);a.href=block.button_url;if(options.editable){a.contentEditable='true';a.dataset.editField='button_label';a.setAttribute('aria-label','Edit button label');a.addEventListener('click',event=>event.preventDefault());}inner.append(a);}
   if(Array.isArray(data.cards)&&data.cards.length){const grid=make(doc,'div','velora-homepage-block-cards');data.cards.slice(0,8).forEach((card,index)=>{if(!card||typeof card!=='object')return;const item=make(doc,'article','velora-homepage-block-card');if(card.image_url&&safePath(card.image_url)){const image=make(doc,'img','',);image.src=card.image_url;image.alt=String(card.image_alt||'');image.loading='lazy';item.append(image);}item.append(editable(doc,'h3','card_title_'+index,card.title||'Card '+(index+1),options.editable),editable(doc,'p','card_body_'+index,card.body||'',options.editable));if(card.button_label&&safePath(card.url)){const link=make(doc,'a','',card.button_label);link.href=card.url;item.append(link);}grid.append(item);});inner.append(grid);}
   section.append(inner);root.append(section);
  });
  main.append(root);
  if(options.editable)doc.addEventListener('input',event=>{const target=event.target.closest('[data-edit-field]');if(!target)return;const section=target.closest('[data-block-id]');if(options.onEdit)options.onEdit({blockId:section?.dataset.blockId||'',field:target.dataset.editField,value:target.textContent});});
  return root;
 };
 window.VeloraHomepageBlocks={render};
 if(location.pathname==='/'&&!new URLSearchParams(location.search).has('velora_preview_page')&&!new URLSearchParams(location.search).has('velora_preview')){
  fetch('/homepage-blocks-data.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}})
   .then(response=>response.ok?response.json():Promise.reject(new Error('Homepage content unavailable')))
   .then(payload=>render(document,payload.blocks||[],{editable:false}))
   .catch(()=>{});
 }
})();