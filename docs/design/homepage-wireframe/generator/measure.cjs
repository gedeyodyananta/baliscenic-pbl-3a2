
const {chromium}=require('playwright');
const fs=require('node:fs');
(async()=>{
const browser=await chromium.launch();
const page=await browser.newPage({viewport:{width:1440,height:900},deviceScaleFactor:1,reducedMotion:'reduce'});
const response=await page.goto(process.env.BALI_WIREFRAME_URL || 'http://127.0.0.1:8775/',{waitUntil:'networkidle'});
if(response.status()!==200)throw Error(response.status());
await page.evaluate(async()=>{await document.fonts.ready;await Promise.all([...document.images].map(i=>{if(i.loading==='lazy')i.loading='eager';return i.decode().catch(()=>{});}));});
const result=await page.evaluate(async()=>{
const props='display position zIndex opacity backgroundColor backgroundImage maskImage maskSize maskPosition maskRepeat color fontFamily fontSize fontWeight lineHeight textAlign textTransform letterSpacing wordSpacing whiteSpace paddingTop paddingRight paddingBottom paddingLeft marginTop marginRight marginBottom marginLeft columnGap rowGap gridTemplateColumns gridTemplateRows justifyContent alignItems aspectRatio objectFit objectPosition borderTopWidth borderRightWidth borderBottomWidth borderLeftWidth borderTopColor borderRightColor borderBottomColor borderLeftColor borderTopStyle borderRightStyle borderBottomStyle borderLeftStyle borderTopLeftRadius borderTopRightRadius borderBottomRightRadius borderBottomLeftRadius textDecorationLine textDecorationColor textDecorationThickness textUnderlineOffset boxShadow overflow'.split(' ');
const rect=r=>[r.x,r.y,r.width,r.height];
const selector=e=>e.tagName.toLowerCase()+(e.id?'#'+e.id:'')+([...e.classList].slice(0,3).map(s=>'.'+s).join(''));
const visible=e=>e.checkVisibility({opacityProperty:true,visibilityProperty:true})&&e.getBoundingClientRect().width>0&&e.getBoundingClientRect().height>0;
const rgba=c=>{const v=c.match(/[\d.]+/g)?.map(Number)||[0,0,0,0];const g=Math.round(.2126*v[0]+.7152*v[1]+.0722*v[2]);return 'rgba('+g+', '+g+', '+g+', '+(v[3]??1)+')';};
const draw=async(e,kind,c,r)=>{
 const canvas=document.createElement('canvas');canvas.width=Math.max(1,Math.ceil(r[2]*3));canvas.height=Math.max(1,Math.ceil(r[3]*3));
 const ctx=canvas.getContext('2d');ctx.scale(canvas.width/r[2],canvas.height/r[3]);
 if(kind==='star'){
  ctx.fillStyle=rgba(c.color);ctx.font=c.fontWeight+' '+c.fontSize+' '+c.fontFamily;ctx.textBaseline='middle';ctx.textAlign='center';ctx.fillText(JSON.parse(getComputedStyle(e,'::before').content),r[2]/2,r[3]/2+.4);
 }else{
  let i=e,url;
  if(kind==='svg'){
   const clone=e.cloneNode(true);
   const svgNodes=[e,...e.querySelectorAll('*')];
   [clone,...clone.querySelectorAll('*')].forEach((n,j)=>{const sc=getComputedStyle(svgNodes[j]);for(const prop of ['stroke','fill','color'])if(sc[prop])n.style[prop]=rgba(sc[prop]).replace(/^rgba\(0, 0, 0, 0\)$/,'none');});
   clone.setAttribute('xmlns','http://www.w3.org/2000/svg');clone.setAttribute('width',r[2]);clone.setAttribute('height',r[3]);
   url=URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(clone)],{type:'image/svg+xml;charset=utf-8'}));
  }
  if(kind==='mask')url=c.maskImage.match(/^url\(["']?(.*?)["']?\)$/)?.[1];
  if(url){i=new Image();i.src=url;await i.decode();} 
  ctx.filter='grayscale(1)';
  if(kind==='mask'){
   const ratio=Math.min(r[2]/i.naturalWidth,r[3]/i.naturalHeight); const w=i.naturalWidth*ratio,h=i.naturalHeight*ratio;
   ctx.drawImage(i,(r[2]-w)/2,(r[3]-h)/2,w,h); ctx.filter='none';ctx.globalCompositeOperation='source-in';ctx.fillStyle=rgba(c.backgroundColor);ctx.fillRect(0,0,r[2],r[3]);
  }else ctx.drawImage(i,0,0,r[2],r[3]);
  if(kind==='svg')URL.revokeObjectURL(url);
 }
 return canvas.toDataURL();
};
const list=[],media={},index=new Map();
const range=document.createRange();
const lines=(e,c)=>{
 const chunks=[];
 for(const n of e.childNodes){
  if(n.nodeType!==3||!n.data.trim())continue;
  let run=[];
  const flush=()=>{
   while(run.length&&/^\s$/.test(run[0].v))run.shift();
   while(run.length&&/^\s$/.test(run.at(-1).v))run.pop();
   if(!run.length)return;
   let t=run.map(o=>o.v).join('').replace(/\s+/g,' ');
   if(c.textTransform==='uppercase')t=t.toUpperCase();
   if(c.textTransform==='lowercase')t=t.toLowerCase();
   const right=Math.max(...run.map(o=>o.r.right));
   chunks.push({text:t,rect:[run[0].r.x,run[0].r.y,right-run[0].r.x,run[0].r.height],alignment:c.textAlign});
   run=[];
  };
  for(let k=0;k<n.length;){
   const v=String.fromCodePoint(n.data.codePointAt(k));range.setStart(n,k);k+=v.length;range.setEnd(n,k);
   const rr=range.getBoundingClientRect();
   if(!rr.width||!rr.height)continue;
   if(run.length&&Math.abs(rr.y-run[0].r.y)>1)flush();
   run.push({v,r:rr});
  }flush();
 }
 return chunks;
};
async function walk(e,section,parent=null){
 if(['script','style','noscript','source','template'].includes(e.localName) )return;
 const c=getComputedStyle(e),r=rect(e.getBoundingClientRect()),id=list.length; if(!visible(e)){ if(c.display==='contents'||(section==='Navigation'&&e.checkVisibility({opacityProperty:true,visibilityProperty:true})))for(const child of e.children)await walk(child,section,parent); return; }
 index.set(e,id);
 const s=Object.fromEntries(props.map(k=>[k,c[k]]));
 const tag=e.localName;
 const data={id,parent,section,tag,selector:selector(e),rect:r,styles:s,lines:lines(e,c)};
 if(e.getAttribute('aria-label'))data.label=e.getAttribute('aria-label');
 if(tag==='a')data.href=e.getAttribute('href');
 if(tag==='img'){data.alt=e.alt;data.naturalSize=[e.naturalWidth,e.naturalHeight];}
 if(tag==='img')data.kind=e.classList.contains('hp-hero-wordmark')||e.classList.contains('bs-footer__wordmark')?'logo':'photo';
 if(tag==='svg')data.kind='svg';
 if(e.classList.contains('fa-star'))data.kind='star';
 if(c.maskImage.startsWith('url('))data.kind='mask';
 list.push(data);
 if(data.kind&&data.kind!=='photo')media[id]=await draw(e,data.kind,c,r);
 if(e.classList.contains('hp-hero-scroll')){
  const p=getComputedStyle(e,'::after');
  data.pseudo={height:p.height,width:p.width,top:p.top,left:p.left,backgroundColor:p.backgroundColor,content:p.content};
 }
 if(tag!=='svg')for(const child of e.children)await walk(child,section,id);
}
const names=['Hero','Featured destinations','Discover more','Booking steps','About Bali Scenic','Visitor reviews','Closing call to action'];
const sections=[...document.querySelectorAll('main > section')]; if(sections.length!==7)throw Error('Sections '+sections.length);
for(const [j,e] of sections.entries())await walk(e,names[j]);
await walk(document.querySelector('footer'),'Footer');
await walk(document.querySelector('#siteHeader'),'Navigation');
return {source:{page:location.pathname,locale:document.documentElement.lang,viewport:[innerWidth,innerHeight],page:[document.documentElement.scrollWidth,document.documentElement.scrollHeight],capture:'Fresh guest session, reduced motion, first visible hero slide and closed navigation.'},sections:sections.map((e,j)=>({name:names[j],rect:rect(e.getBoundingClientRect())})).concat({name:'Footer',rect:rect(document.querySelector('footer').getBoundingClientRect())}),elements:list,media};
});
await page.screenshot({path:'source.png',fullPage:true,animations:'disabled'});
fs.writeFileSync('raw.json',JSON.stringify(result));await browser.close();
console.log(result.source,result.sections,result.elements.length,Object.keys(result.media).length);
})().catch(e=>{console.error(e);process.exit(1);});




