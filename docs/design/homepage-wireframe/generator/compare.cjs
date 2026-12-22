
const {chromium}=require('playwright');
const fs=require('node:fs');
const folder=require('node:path').resolve(__dirname,'..')+'/';
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1000,height:600}});
const ref=fs.readFileSync(folder+'homepage-reference-1440.png').toString('base64'),wf=fs.readFileSync(folder+'bali-scenic-homepage@2x.png').toString('base64');
const raw=JSON.parse(fs.readFileSync(folder+'homepage-measurements.json')),scene=JSON.parse(fs.readFileSync(folder+'bali-scenic-homepage.excalidraw'));
await p.setContent('<body style="margin:0"><canvas id=c></canvas></body>');
const report=await p.evaluate(async({ref,wf,raw,scene})=>{
const im=async(src)=>{const i=new Image();i.src='data:image/png;base64,'+src;await i.decode();return i;};
const a=await im(ref),b=await im(wf),c=document.getElementById('c');
c.width=1000;c.height=Math.ceil(a.height*490/1440);const ctx=c.getContext('2d');ctx.fillStyle='#808080';ctx.fillRect(0,0,c.width,c.height);ctx.drawImage(a,0,0,490,c.height);ctx.drawImage(b,510,0,490,c.height);
const exact=(r,q)=>r.every((v,i)=>Math.abs(v-q[i])<0.005);
const rect=e=>[e.x,e.y,e.width,e.height];
const photos=raw.elements.filter(e=>e.kind==='photo'),texts=raw.elements.flatMap(e=>e.lines.map(l=>[e.id,l.text]));
const ids=new Map(raw.elements.map(e=>[e.id,e]));
const visualElements=scene.elements.filter(e=>!e.isDeleted);
const badText=visualElements.filter(e=>e.type==='text'&&(e.x<0||e.y<0||e.x+e.width>1440.01||e.y+e.height>7813.01||!ids.get(e.customData.sourceId).lines.some(l=>l.text===e.text)));
const missingText=texts.filter(([id,text])=>!visualElements.some(e=>e.type==='text'&&e.customData.sourceId===id&&e.text===text));
const missingPhotos=photos.filter(x=>!visualElements.some(e=>e.customData.kind==='Photo placeholder'&&e.customData.sourceId===x.id&&exact(rect(e),x.rect)));
const missingGraphics=raw.elements.filter(e=>e.kind&&e.kind!=='photo'&&!visualElements.some(v=>v.type==='image'&&v.customData.sourceId===e.id&&exact(rect(v),e.rect)));
const offsets=raw.sections.map(s=>({name:s.name,rect:s.rect,sourceBoxes:raw.elements.filter(e=>e.section===s.name).length,wireframeElements:visualElements.filter(e=>e.customData.section===s.name).length}));
const nav=visualElements.filter(e=>e.type==='ellipse'&&e.customData.section==='Navigation');
const collision=[];
const t=visualElements.filter(e=>e.type==='text');
for(let i=0;i<t.length;i++)for(let j=i+1;j<t.length;j++){
 const l=t[i],r=t[j];
 const dx=Math.min(l.x+l.width,r.x+r.width)-Math.max(l.x,r.x);
 const dy=Math.min(l.y+l.height,r.y+r.height)-Math.max(l.y,r.y);
 if(dx>2&&dy>4)collision.push([l.text,r.text,dx,dy]);
}
const tmp=document.createElement('canvas'), tc=tmp.getContext('2d',{willReadFrequently:true});
tmp.width=b.width;tmp.height=128;let nongray=0;
for(let y=0;y<b.height;y+=128){tc.clearRect(0,0,tmp.width,tmp.height);tc.drawImage(b,0,-y);const d=tc.getImageData(0,0,tmp.width,tmp.height).data;for(let i=0;i<d.length;i+=4)if(d[i]!==d[i+1]||d[i]!==d[i+2])nongray++;}
return {photos:photos.length,textLines:texts.length,artwork:20,navDots:nav.length,nongray,reference:[a.width,a.height],png:[b.width,b.height],badText,missingText,missingPhotos,missingGraphics,collision,offsets};
},{ref,wf,raw,scene});
if(report.nongray||report.badText.length||report.missingText.length||report.missingPhotos.length||report.missingGraphics.length||report.collision.length||report.navDots!==9)throw Error(JSON.stringify(report));fs.writeFileSync('qa-results.json',JSON.stringify(report,null,2));
await p.locator('canvas').screenshot({path:folder+'homepage-side-by-side.png'});
const sectionFolder=folder+'sections/';
fs.mkdirSync(sectionFolder,{recursive:true});
const names=['navigation-and-hero','featured-destinations','discover-more','booking-steps','about-bali-scenic','visitor-reviews','closing-call-to-action','footer'];
for(const [i,section] of raw.sections.entries()){
 const top=Math.round(section.rect[1]*2);
 const height=Math.round((section.rect[1]+section.rect[3])*2)-top;
 const png=await p.evaluate(async({wf,top,height})=>{
  const i=new Image();i.src='data:image/png;base64,'+wf;await i.decode();
  const c=document.createElement('canvas');c.width=i.width;c.height=height;
  c.getContext('2d').drawImage(i,0,top,i.width,height,0,0,i.width,height);
  return c.toDataURL('image/png').split(',')[1];
 },{wf,top,height});
 const filename=String(i+1).padStart(2,'0')+'-'+names[i]+'.png';
 fs.writeFileSync(sectionFolder+filename,Buffer.from(png,'base64'));
 console.log(filename,report.png[0]+' × '+height);
}
await b.close()})().catch(e=>{console.error(e);process.exit(1)});


