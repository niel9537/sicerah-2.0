(() => {
 const app=document.querySelector('.pc-app');if(!app)return;
 const $=id=>document.getElementById('pc-'+id);
 let level='program',parent=null,page=1,last=1,path=[],kind='all',request,detailRequest,previous;
 const node=(tag,text,className)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;if(className)n.className=className;return n;};
 const format=v=>v===null||v===undefined?'Belum tersedia':Number(v).toLocaleString('id-ID',{maximumFractionDigits:4});
 function crumbs(){
  $('breadcrumb').replaceChildren();
  const all=node('button','Semua program');all.type='button';all.onclick=()=>{path=[];level='program';parent=null;page=1;load();};$('breadcrumb').append(all);
  path.forEach((item,index)=>{const button=node('button',item.name);button.type='button';button.onclick=()=>{path=path.slice(0,index+1);level=item.level==='program'?'kegiatan':'subkegiatan';parent=item.id;page=1;load();};$('breadcrumb').append(node('span','→'),button);});
 }
 async function load(){
  request?.abort();request=new AbortController();$('status').textContent='Memuat '+level+'…';$('nodes').setAttribute('aria-busy','true');crumbs();
  const url=new URL(app.dataset.children);Object.entries({level,parent,page,kind,q:$('query').value}).forEach(([k,v])=>{if(v!==null&&v!=='')url.searchParams.set(k,v);});
  try{const response=await fetch(url,{signal:request.signal,headers:{Accept:'application/json'}});if(!response.ok)throw new Error();const data=await response.json();last=data.last_page;$('nodes').replaceChildren();
   data.items.forEach(item=>{const card=node('article',undefined,'pc-node');card.append(node('span',item.code||'Tanpa kode','pc-code'),node('h3',item.name));if(item.opd)card.append(node('p',item.opd));if(item.priority_reference)card.append(node('small','Nomenklatur prioritas · PDF hlm. '+item.priority_reference.pdf_page));const actions=node('div',undefined,'pc-node-actions');const detail=node('button','Indikator & pagu ↗');detail.type='button';detail.onclick=()=>show(item,detail);actions.append(detail);
    if(item.level!=='subkegiatan'){const next=node('button',item.children+' '+(item.level==='program'?'kegiatan':'subkegiatan')+' →');next.type='button';next.onclick=()=>{path.push(item);parent=item.id;level=item.level==='program'?'kegiatan':'subkegiatan';page=1;$('query').value='';load();};actions.append(next);}card.append(actions);$('nodes').append(card);
   });$('status').textContent=data.total?`${data.total} ${level} pada tingkat ini`:'Belum ada data pada tingkat ini.';$('page').textContent=`${data.page} / ${data.last_page}`;$('prev').disabled=page<=1;$('next').disabled=page>=last;
  }catch(error){if(error.name!=='AbortError')$('status').textContent='Data belum dapat dimuat. Gunakan Cari untuk mencoba lagi.';}finally{$('nodes').removeAttribute('aria-busy');}
 }
 function fact(parent,label,value,unit=''){
  const block=node('div',undefined,'pc-fact');block.append(node('dt',label),node('dd',value?.value===null||!value?'Belum tersedia':format(value.value)+(unit?' '+unit:'')));
  if(value?.file)block.append(node('small',`${value.file} · ${value.sheet||''} baris ${value.row??'—'}`));if(value?.status&&value.status!=='reported')block.append(node('small','Status: '+value.status));parent.append(block);
 }
 async function show(item,button){
  previous=button;detailRequest?.abort();detailRequest=new AbortController();$('dialog-title').textContent=item.name;$('dialog-body').textContent='Memuat indikator dan pendanaan…';$('dialog').showModal();
  const url=new URL(app.dataset.detail);Object.entries({level:item.level,id:item.id,year:$('year').value,quarter:$('quarter').value}).forEach(([k,v])=>url.searchParams.set(k,v));
  try{const response=await fetch(url,{signal:detailRequest.signal,headers:{Accept:'application/json'}});if(!response.ok)throw new Error();const data=await response.json();$('dialog-body').replaceChildren();$('dialog-body').append(node('p',`${data.code} · ${data.year} · Triwulan ${data.quarter}`,'pc-note'));const budget=node('dl',undefined,'pc-facts');fact(budget,'Pagu RKPD',data.budget.target,'Rp');fact(budget,'Pagu indikatif Renstra',data.budget.indicative,'Rp');fact(budget,'Realisasi anggaran kumulatif',data.budget.actual,'Rp');$('dialog-body').append(budget);
   data.indicators.forEach(indicator=>{const section=node('section',undefined,'pc-indicator');section.append(node('h3',indicator.name));const dl=node('dl',undefined,'pc-facts');fact(dl,'Target RKPD',indicator.target,indicator.unit);fact(dl,'Target Renstra',indicator.renstra,indicator.unit);fact(dl,'Realisasi kinerja',indicator.actual,indicator.unit);const achievement=node('div',undefined,'pc-fact');achievement.append(node('dt','Capaian'),node('dd',indicator.achievement===null?'Belum dapat dihitung':format(indicator.achievement)+'%'));dl.append(achievement);section.append(dl);$('dialog-body').append(section);});
   if(!data.indicators.length)$('dialog-body').append(node('p','Indikator belum tercatat pada lingkup ini. Telusuri kegiatan atau subkegiatan untuk detail lainnya.'));$('dialog-body').append(node('p',data.note,'pc-note'));
  }catch(error){if(error.name!=='AbortError')$('dialog-body').textContent='Detail belum dapat dimuat. Tutup dan coba lagi.';}
 }
 $('close').onclick=()=>$('dialog').close();$('dialog').addEventListener('close',()=>{detailRequest?.abort();previous?.focus();});
 $('search').onsubmit=event=>{event.preventDefault();page=1;load();};$('prev').onclick=()=>{if(page>1){page--;load();}};$('next').onclick=()=>{if(page<last){page++;load();}};
 app.querySelectorAll('[data-theme]').forEach(button=>button.onclick=()=>{app.querySelectorAll('[data-theme]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));app.querySelectorAll('[data-policy]').forEach(panel=>panel.hidden=panel.dataset.policy!==button.dataset.theme);});
 app.querySelectorAll('[data-kind]').forEach(button=>button.onclick=()=>{app.querySelectorAll('[data-kind]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));kind=button.dataset.kind;$('priority').hidden=kind!=='priority';path=[];parent=null;level='program';page=1;load();});
 load();
})();
