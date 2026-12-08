(() => {
  const form=document.querySelector('[data-profile-location-form]');
  if(!form)return;
  const country=form.querySelector('[data-country-select]');
  const city=form.querySelector('[data-city-select]');
  const options=Array.from(city.options).filter(option=>option.value!=='');
  const update=()=>{
    const selected=country.value;
    options.forEach(option=>{
      const visible=option.dataset.country===selected;
      option.hidden=!visible;
      option.disabled=!visible;
    });
    if(city.selectedOptions[0]?.disabled)city.value='';
  };
  country.addEventListener('change',update);
  update();
})();
