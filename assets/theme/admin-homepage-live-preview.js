(() => {
  'use strict';
  const frame=document.getElementById('velora-live-homepage'),status=document.getElementById('preview-status');
  if(!frame||!status)return;
  frame.addEventListener('load',async()=>{
    try{
      const response=await fetch('/admin/homepage-preview-data.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
      if(!response.ok)throw new Error('Draft preview data is unavailable ('+response.status+').');
      const payload=await response.json();if(payload.preview!==true||!Array.isArray(payload.blocks))throw new Error('The authenticated preview response is invalid.');
      const doc=frame.contentDocument;if(!doc)throw new Error('The public homepage preview could not be accessed.');
      const renderer=frame.contentWindow.VeloraHomepageBlocks;if(!renderer||typeof renderer.render!=='function')throw new Error('The public homepage renderer did not load.');
      renderer.render(doc,payload.blocks,{preview:true,editable:true,onEdit:edit=>{if(window.opener&&!window.opener.closed)window.opener.postMessage({type:'velora-homepage-preview-edit',...edit},location.origin);}});
      status.textContent='Loaded the actual public homepage and its shared renderer with '+payload.blocks.length+' saved sections. Edit highlighted text directly; save each changed section in the builder to record a revision.';
    }catch(error){status.textContent=error.message||'The homepage preview could not be loaded.';}
  });
})();