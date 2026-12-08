(() => {
 const table=document.querySelector('[data-location-admin]'); if(!table)return;
 const regionOptions=['Europe','Asia','Africa','Americas','Oceania']; const statusOptions=['Available','Requires Confirmation','Coming Soon','Unavailable'];
 const names=new Intl.DisplayNames(['en'],{type:'region'});
 const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const form=table.closest('form'); const renumber=()=>{};
 const makeOptions=(items,selected)=>items.map(x=>`<option value="${x}"${x===selected?' selected':''}>${x}</option>`).join('');
 const addRow=(country={code:'',region:'Europe',status:'Coming Soon',featured:false})=>{
  const row=document.createElement('tr'); row.innerHTML=`<td><input data-field="code" pattern="[A-Za-z]{2}" maxlength="2" value="${esc(country.code||'')}" aria-label="Two-letter country code" required></td><td class="location-admin-name">${esc(country.code ? names.of(country.code) : 'New country')}</td><td><select data-field="region" aria-label="Region">${makeOptions(regionOptions,country.region)}</select></td><td><select data-field="status" aria-label="Availability status">${makeOptions(statusOptions,country.status)}</select></td><td><input data-field="featured" type="checkbox" value="1" aria-label="Feature on homepage"${country.featured?' checked':''}></td><td><button class="location-admin-remove" type="button">Remove</button></td>`;
  table.querySelector('tbody').append(row); renumber();
 };
 table.addEventListener('input',e=>{if(e.target.dataset.field==='code'){e.target.value=e.target.value.toUpperCase();e.target.closest('tr').querySelector('.location-admin-name').textContent=names.of(e.target.value)||'New country';}});
 table.addEventListener('click',e=>{if(e.target.matches('.location-admin-remove')){e.target.closest('tr').remove();renumber();}});
 table.querySelectorAll('tbody tr').forEach(row=>{const code=row.querySelector('[data-field=code]')?.value||'';const label=row.querySelector('.location-admin-name');if(label)label.textContent=names.of(code)||code;});
 form?.addEventListener('submit',()=>{const payload=[...table.querySelectorAll('tbody tr')].map(row=>({code:row.querySelector('[data-field=code]')?.value||'',region:row.querySelector('[data-field=region]')?.value||'',status:row.querySelector('[data-field=status]')?.value||'',featured:!!row.querySelector('[data-field=featured]')?.checked}));const field=form.querySelector('[name=locations_json]');if(field)field.value=JSON.stringify(payload);});
 document.querySelector('[data-location-add]')?.addEventListener('click',()=>addRow());
 document.querySelector('[data-location-filter]')?.addEventListener('input',e=>{const q=e.target.value.trim().toLowerCase();table.querySelectorAll('tbody tr').forEach(r=>r.hidden=!r.textContent.toLowerCase().includes(q));});
})();
