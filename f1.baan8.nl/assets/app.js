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

// Changelog cleanup is independent from the test-data reset and always explicit.
document.querySelectorAll('[data-changelog-cleanup]').forEach(form=>form.addEventListener('submit',event=>{
  const scope=form.elements.retention.value;
  const question=scope==='all'?'Alle changelogregels verwijderen?':'Changelogregels ouder dan '+scope+' dagen verwijderen?';
  const response=window.prompt(question+' Typ OPSCHONEN om te bevestigen.');
  if(response!=='OPSCHONEN'){event.preventDefault();return;}
  form.elements.confirm_cleanup.value=response;
}));

// E-maillog cleanup requires its own confirmation, independent of changelog/reset actions.
document.querySelectorAll('[data-mail-log-cleanup]').forEach(form=>form.addEventListener('submit',event=>{
  const scope=form.elements.retention.value;
  const question=scope==='all'?'Alle e-maillogregels verwijderen?':'E-maillogregels ouder dan '+scope+' dagen verwijderen?';
  const response=window.prompt(question+' Typ OPSCHONEN om te bevestigen.');
  if(response!=='OPSCHONEN'){event.preventDefault();return;}
  form.elements.confirm_cleanup.value=response;
}));
