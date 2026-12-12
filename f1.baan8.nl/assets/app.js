document.querySelector('.menu-toggle')?.addEventListener('click',event=>{const nav=document.querySelector('#site-navigation');const open=nav?.classList.toggle('open')??false;event.currentTarget.setAttribute('aria-expanded',String(open));event.currentTarget.setAttribute('aria-label',open?'Navigatiemenu sluiten':'Navigatiemenu openen')});
document.querySelectorAll('[data-unique-group]').forEach(select=>select.addEventListener('change',()=>{const group=select.dataset.uniqueGroup;const chosen=[...document.querySelectorAll(`[data-unique-group="${group}"]`)].map(x=>x.value).filter(Boolean);document.querySelectorAll(`[data-unique-group="${group}"] option`).forEach(o=>{o.disabled=o.value&&chosen.includes(o.value)&&o.parentElement.value!==o.value})}));
document.querySelectorAll('[data-countdown]').forEach(el=>{const end=new Date(el.dataset.countdown).getTime();const tick=()=>{const d=end-Date.now();if(d<=0){el.textContent='Voorspellingen gesloten';return}const days=Math.floor(d/864e5),h=Math.floor(d/36e5)%24,m=Math.floor(d/6e4)%60;el.textContent=`${days}d ${h}u ${m}m`;setTimeout(tick,30000)};tick()});
const resultSelects=[...document.querySelectorAll('[data-result-position]')];const syncResultPositions=()=>{const used=resultSelects.map(s=>s.value).filter(v=>/^\d+$/.test(v));resultSelects.forEach(s=>[...s.options].forEach(o=>{o.disabled=/^\d+$/.test(o.value)&&used.includes(o.value)&&s.value!==o.value}))};resultSelects.forEach(s=>s.addEventListener('change',syncResultPositions));syncResultPositions();

document.querySelectorAll('[data-double-reset]').forEach(form=>form.addEventListener('submit',event=>{
  const first=window.prompt('Weet je het zeker? Typ OK! om verder te gaan.');
  if(first!=='OK!'){event.preventDefault();return;}
  const second=window.prompt('Weet je het heel, heel zeker? Typ opnieuw OK! om alle voorspellingen te wissen.');
  if(second!=='OK!'){event.preventDefault();return;}
  form.elements.confirm_one.value=first;form.elements.confirm_two.value=second;
}));
