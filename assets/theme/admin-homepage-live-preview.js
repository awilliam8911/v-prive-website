(() => {
  'use strict';
  const frame=document.getElementById('velora-live-homepage');
  const status=document.getElementById('preview-status');
  if(!frame||!status)return;
  const safePath=value=>typeof value==='string'&&/^\/(?!\/)[A-Za-z0-9/_.-]+$/.test(value)&&!value.includes('..');
  const node=(doc,tag,cls,text)=>{const el=doc.createElement(tag);if(cls)el.className=cls;if(text!==undefined)el.textContent=String(text);return el;};
  const field=(doc,tag,name,value,cls)=>{const el=node(doc,tag,cls,value||'');el.contentEditable='true';el.dataset.editField=name;el.setAttribute('aria-label','Edit '+name.replace('_',' '));el.title='Click to edit '+name.replace('_',' ');return el;};
  const render=(doc,blocks)=>{
    const main=doc.querySelector('main')||doc.querySelector('#main')||doc.body;
    const root=node(doc,'div','velora-draft-preview-root');
    const banner=node(doc,'div','velora-draft-preview-banner','ADMIN PREVIEW · Saved draft sections · Changes are not public until saved and published');
    root.append(banner);
    blocks.forEach(block=>{
      const section=node(doc,'section','velora-draft-section');
      section.dataset.blockId=String(block.id);
      let data={};try{const parsed=JSON.parse(block.content_data||'{}');if(parsed&&typeof parsed==='object'&&!Array.isArray(parsed))data=parsed;}catch(_){}
      const layout=['standard','wide','split','banner','cards'].includes(data.layout)?data.layout:'standard';
      const theme=['light','dark','brand','muted'].includes(data.theme)?data.theme:'light';
      section.dataset.layout=layout;section.dataset.theme=theme;section.dataset.alignment=['left','center','right'].includes(data.alignment)?data.alignment:'left';
      const inner=node(doc,'div','velora-draft-section-inner');
      if(data.image_url&&safePath(data.image_url)){const img=node(doc,'img','velora-draft-section-image');img.src=data.image_url;img.alt=String(data.image_alt||'');inner.append(img);}
      if(block.eyebrow)inner.append(field(doc,'p','eyebrow',block.eyebrow,'velora-draft-eyebrow'));
      inner.append(field(doc,'h2','title',block.title,'velora-draft-title'));
      if(block.body)inner.append(field(doc,'p','body',block.body,'velora-draft-body'));
      if(block.button_label&&safePath(block.button_url)){const a=node(doc,'a','velora-draft-button',block.button_label);a.href=block.button_url;a.addEventListener('click',event=>event.preventDefault());a.contentEditable='true';a.dataset.editField='button_label';a.setAttribute('aria-label','Edit button label');inner.append(a);}
      if(Array.isArray(data.cards)&&data.cards.length){const grid=node(doc,'div','velora-draft-card-grid');data.cards.slice(0,8).forEach((card,index)=>{if(!card||typeof card!=='object')return;const article=node(doc,'article','velora-draft-card');if(card.image_url&&safePath(card.image_url)){const img=node(doc,'img','');img.src=card.image_url;img.alt=String(card.image_alt||'');article.append(img);}article.append(node(doc,'h3','',card.title||'Card '+(index+1)),node(doc,'p','',card.body||''));grid.append(article);});inner.append(grid);}
      section.append(inner);root.append(section);
    });
    const style=node(doc,'style','');
    style.textContent='.velora-draft-preview-root{position:relative;isolation:isolate;margin:2rem auto;max-width:1280px;padding:1rem}.velora-draft-preview-banner{position:sticky;top:0;z-index:99999;padding:12px 18px;background:#30281f;color:#fff;text-align:center;font:600 12px/1.4 Arial,sans-serif;letter-spacing:.08em}.velora-draft-section{margin:22px 0;padding:clamp(24px,5vw,64px);border:2px dashed #b28a55;border-radius:8px;background:#f6f1e8;color:#27231e}.velora-draft-section[data-theme=dark]{background:#17191d;color:#f7f4ed}.velora-draft-section[data-theme=brand]{background:#30281f;color:#f7f4ed}.velora-draft-section[data-theme=muted]{background:#e7e3dc;color:#30281f}.velora-draft-section[data-alignment=center]{text-align:center}.velora-draft-section[data-alignment=right]{text-align:right}.velora-draft-section-inner{max-width:1100px;margin:auto}.velora-draft-section[data-layout=wide] .velora-draft-section-inner{max-width:none}.velora-draft-section[data-layout=split] .velora-draft-section-inner{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:2rem;align-items:center}.velora-draft-section[data-layout=banner]{padding:clamp(40px,8vw,100px)}.velora-draft-eyebrow{font-size:.8rem;letter-spacing:.16em;text-transform:uppercase}.velora-draft-title{font:500 clamp(2rem,5vw,4rem)/1.08 Georgia,serif}.velora-draft-body{max-width:760px;font-size:1.05rem;line-height:1.8}.velora-draft-button{display:inline-block;margin-top:1rem;padding:.85rem 1.3rem;border:1px solid currentColor;color:inherit;text-decoration:none}.velora-draft-section-image{display:block;max-width:min(100%,520px);max-height:420px;object-fit:cover;margin:0 auto 1.2rem}.velora-draft-card-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:1rem;margin-top:1.5rem}.velora-draft-card{padding:1rem;border:1px solid currentColor}.velora-draft-card img{width:100%;height:180px;object-fit:cover}.velora-draft-section [contenteditable=true]{outline:1px dashed transparent;outline-offset:4px;cursor:text}.velora-draft-section [contenteditable=true]:hover,.velora-draft-section [contenteditable=true]:focus{outline-color:#b28a55;background:rgba(178,138,85,.09)}@media(max-width:680px){.velora-draft-section[data-layout=split] .velora-draft-section-inner{display:block}.velora-draft-preview-root{padding:.4rem}}';
    doc.head.append(style);
    main.append(root);
    doc.addEventListener('input',event=>{
      const target=event.target.closest('[data-edit-field]');if(!target)return;
      const section=target.closest('[data-block-id]');if(!section)return;
      if(window.opener&&!window.opener.closed)window.opener.postMessage({type:'velora-homepage-preview-edit',blockId:section.dataset.blockId,field:target.dataset.editField,value:target.textContent},location.origin);
    });
    return root;
  };
  frame.addEventListener('load',async()=>{
    try{
      const response=await fetch('/admin/homepage-preview-data.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
      if(!response.ok)throw new Error('Draft preview data is unavailable ('+response.status+').');
      const payload=await response.json();if(payload.preview!==true||!Array.isArray(payload.blocks))throw new Error('The authenticated preview response is invalid.');
      const doc=frame.contentDocument;if(!doc)throw new Error('The public homepage preview could not be accessed.');
      const blocks=payload.blocks.filter(item=>item&&['draft','published'].includes(item.status));
      render(doc,blocks);
      status.textContent='Loaded the real public homepage with '+blocks.length+' saved homepage sections. Edit highlighted text directly in the page, then save each changed section in the builder.';
    }catch(error){status.textContent=error.message||'The homepage preview could not be loaded.';}
  });
})();