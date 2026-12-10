(() => {
  'use strict';
  const frame=document.getElementById('velora-live-homepage'),status=document.getElementById('preview-status');
  if(!frame||!status)return;
  const deviceStatus=document.getElementById('preview-device-status');
  document.querySelectorAll('[data-preview-width]').forEach(button=>button.addEventListener('click',()=>{
    const width=button.dataset.previewWidth||'100%';frame.style.width=width;frame.style.maxWidth=width==='100%'?'100%':width;frame.style.marginInline='auto';
    document.querySelectorAll('[data-preview-width]').forEach(item=>item.setAttribute('aria-pressed',item===button?'true':'false'));
    if(deviceStatus)deviceStatus.textContent=(width==='100%'?'Desktop':width==='768px'?'Tablet':'Mobile')+' viewport selected ('+width+').';
  }));
  const markReady=()=>{
    const doc=frame.contentDocument;if(!doc)return false;
    const wrapper=doc.querySelector('[data-velora-home-builder]');
    if(!wrapper)return false;
    const count=wrapper.querySelectorAll('.velora-homepage-block').length;
    status.textContent='Loaded the real public homepage with '+count+' saved homepage sections using the same rendering code visitors see. Edit highlighted text directly; save each changed section in the builder to record a revision.';
    return true;
  };
  frame.addEventListener('load',()=>{
    try{
      const doc=frame.contentDocument,win=frame.contentWindow;
      if(!doc||!win)throw new Error('The public homepage preview could not be accessed.');
      if(markReady())return;
      const observer=new MutationObserver(()=>{if(markReady())observer.disconnect();});
      observer.observe(doc.documentElement,{childList:true,subtree:true});
      win.addEventListener('velora-homepage-preview-ready',()=>{markReady();observer.disconnect();},{once:true});
      window.setTimeout(()=>{if(!markReady())status.textContent='The homepage preview did not finish loading. Check the authenticated preview endpoint and browser console.';observer.disconnect();},12000);
    }catch(error){status.textContent=error.message||'The homepage preview could not be loaded.';}
  });
  window.addEventListener('message',event=>{
    if(event.origin!==location.origin||event.source!==frame.contentWindow||!event.data||event.data.type!=='velora-homepage-preview-edit')return;
    try{if('BroadcastChannel' in window){const channel=new BroadcastChannel('velora-homepage-preview');channel.postMessage(event.data);channel.close();}}catch(_){}
    if(window.opener&&!window.opener.closed)window.opener.postMessage(event.data,location.origin);
  });
})();