
const fs=require('node:fs'),path=require('node:path');
const mobile=process.env.BALI_MOBILE==='1'; const pngWidth=mobile?780:2880; const segmentLimit=mobile?780:1840;
const root=process.env.BALI_BATCH_OUTPUT||path.resolve(__dirname,mobile?'../../wireframe-prototype-mobile':'../../wireframe-prototype');
const pages=fs.readFileSync(path.join(__dirname,'pages.psv'),'utf8').replace(/^\uFEFF/,'').trim().split(/\r?\n/).map(row=>row.split('|'));
const sections={'01-Public':'Halaman Publik','02-Customer':'Halaman Pelanggan','03-Admin':'Halaman Administrator'};
const index=['# Indeks Wireframe dan Prototipe Bali Scenic','',mobile?'Dokumentasi seluler menggunakan viewport 390 × 844 piksel CSS. Semua PNG diekspor pada skala 2×. Berkas prototipe merupakan tangkapan layar aplikasi lokal dengan data uji.':'Dokumentasi desktop menggunakan viewport 1440 × 900 piksel CSS. Semua PNG diekspor pada skala 2×. Berkas prototipe merupakan tangkapan layar aplikasi lokal dengan data uji.',''];
let exported=0,parts=0;
const missed=[];
function png(pathname){const b=fs.readFileSync(pathname);return [b.readUInt32BE(16),b.readUInt32BE(20)];}
for(const [group,label] of Object.entries(sections)){
 if(mobile&&group==='03-Admin')continue;
 const result=JSON.parse(fs.readFileSync(path.join(root,group+'-verification.json')));
 const docs={wireframe:['# Keterangan Wireframe · '+label,''],prototype:['# Keterangan Prototipe · '+label,'']};
 index.push('## '+label,'','| No. | Halaman | Excalidraw | Wireframe 2× | Prototipe 2× | Bagian |','| --- | --- | --- | --- | --- | ---: |');
 for(const entry of result.sort((a,b)=>a.index-b.index)){
  const [,,, ,title,description,flow]=pages[entry.index];
  if(!entry.stem){missed.push([group,title,entry.reason]);continue;}
  const {stem,bounds,h}=entry,number=String(entry.index+1).padStart(2,'0');
  const [w,hh]=png(path.join(root,group,stem,'prototype',stem+'.png'));
  const wire=png(path.join(root,group,stem,'wireframe',stem+'.png'));
  if(w!==pngWidth||hh!==h*2||wire[0]!==w||wire[1]!==hh)throw Error('Image dimensions do not match '+stem);
  const count=bounds.length-1;
  if(count>1)parts+=count;
  for(const [mode,doc] of Object.entries(docs)){
   const img=(suffix)=>stem+'/'+mode+'/'+stem+suffix+'.png';
   const properlySized=bounds.slice(1).every((end,i)=>end-bounds[i]<=segmentLimit);
   doc.push('## '+number+' · '+title,'','**Gambar '+number+'. '+(mode==='wireframe'?'Wireframe ':'Tampilan prototipe ')+title+(mobile?' pada perangkat seluler.**':' pada desktop.**'),'',description,'','**Alur interaksi.** '+flow,'','[Gambar utuh 2×]('+img('')+')');
   if(count>1){
    doc.push('');
    for(let i=0;i<count;i++){
     const link=img('-bagian-'+String(i+1).padStart(2,'0'));
     const size=png(path.join(root,group,link));
     if(size[0]!==pngWidth||size[1]!==2*(bounds[i+1]-bounds[i]))throw Error('Mismatched crop '+link);
     doc.push('- [Gambar '+number+'.'+(i+1)+'. '+title+' bagian '+(i+1)+'.]('+link+')');
    }
   }
   if(!properlySized)doc.push('','Bagian yang panjang dapat diperkecil secara proporsional agar komponen tetap utuh.');
   doc.push('');
  }
  exported++;
  index.push('| '+number+' | '+title+' | [Berkas]('+group+'/'+stem+'/wireframe/'+stem+'.excalidraw) | [PNG]('+group+'/'+stem+'/wireframe/'+stem+'.png) | [PNG]('+group+'/'+stem+'/prototype/'+stem+'.png) | '+count+' |');
 }
 index.push('','[Keterangan wireframe]('+group+'/captions-wireframe-id.md) · [Keterangan prototipe]('+group+'/captions-prototype-id.md)','');
 for(const [mode,doc] of Object.entries(docs))fs.writeFileSync(path.join(root,group,'captions-'+mode+'-id.md'),doc.join('\n')+'\n');
}
index.push('## Penempatan pada A4','',mobile?'Pertahankan rasio asli. Pada lebar 9 cm, segmen 780 piksel CSS memiliki tinggi 18 cm, sehingga tersisa 4,7 cm untuk keterangan dalam area isi 22,7 cm. Untuk gambar tunggal yang lebih tinggi, sesuaikan lebarnya secara proporsional.':'Gunakan lebar gambar hingga 14 cm dan pertahankan rasio asli. Segmen dengan tinggi maksimum 1840 piksel CSS akan berukuran sekitar 17,9 cm pada lebar 14 cm. Tersedia sekitar 4,8 cm dari tinggi area isi 22,7 cm untuk keterangan dan deskripsi. Gunakan segmen untuk halaman panjang.','');
if(missed.length){index.push('## Halaman yang belum berhasil direkam','',...missed.map(([group,title,reason])=>'- '+title+' ('+group+'). '+reason),'');}
fs.writeFileSync(path.join(root,'INDEX.md'),index.join('\n')+'\n');
console.log(JSON.stringify({exported,segmentedPairs:parts,missed}));


