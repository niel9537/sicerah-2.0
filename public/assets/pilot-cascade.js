(() => {
 const dialog=document.getElementById('pilot-dialog'),body=document.getElementById('pilot-detail-body');
 if(!dialog)return;
 let previous,controller;
 document.getElementById('pilot-close').addEventListener('click',()=>dialog.close());
 dialog.addEventListener('close',()=>{controller?.abort();previous?.focus();});
 document.querySelectorAll('[data-detail-url]').forEach(button=>button.addEventListener('click',async()=>{
  previous=button;controller?.abort();controller=new AbortController();body.textContent='Memuat data…';dialog.showModal();
  try{
   const response=await fetch(button.dataset.detailUrl,{headers:{Accept:'application/json'},signal:controller.signal});if(!response.ok)throw new Error();
   const data=await response.json();body.replaceChildren();const title=document.createElement('h3');title.textContent=data.nama;body.append(title);
   const dl=document.createElement('dl');Object.entries({tahun:'Tahun',wilayah:'Wilayah',satuan:'Satuan',target:'Target',realisasi:'Realisasi',capaian:'Capaian',sumber:'Sumber',versi:'Versi',halaman_pdf:'Halaman sumber',status_verifikasi:'Verifikasi'}).forEach(([key,label])=>{const dt=document.createElement('dt'),dd=document.createElement('dd');dt.textContent=label;dd.textContent=data[key]??'Belum tersedia';dl.append(dt,dd);});body.append(dl);
  }catch(error){if(error.name!=='AbortError')body.textContent='Detail belum dapat dimuat. Tutup dan coba kembali.';}
 }));
})();
