module.exports=async({referenceTime}={})=>{
if(referenceTime){
 for(const node of document.querySelectorAll('time[datetime]')){
  if(!/\bago$|yang lalu$/i.test(node.textContent.trim()))continue;
  const elapsed=(referenceTime-Date.parse(node.dateTime))/1000;
  if(!Number.isFinite(elapsed)||elapsed<1)continue;
  const units=[['year',31536000],['month',2628000],['week',604800],['day',86400],['hour',3600],['minute',60],['second',1]];
  const [unit,seconds]=units.find(([,size])=>elapsed>=size);
  node.textContent=new Intl.RelativeTimeFormat(document.documentElement.lang||'en',{numeric:'always'}).format(-Math.floor(elapsed/seconds),unit);
 }
}
const props='display position zIndex opacity backgroundColor backgroundImage maskImage maskSize maskPosition maskRepeat color fontFamily fontSize fontWeight lineHeight textAlign textTransform letterSpacing wordSpacing whiteSpace paddingTop paddingRight paddingBottom paddingLeft marginTop marginRight marginBottom marginLeft columnGap rowGap gridTemplateColumns gridTemplateRows justifyContent alignItems aspectRatio objectFit objectPosition borderTopWidth borderRightWidth borderBottomWidth borderLeftWidth borderTopColor borderRightColor borderBottomColor borderLeftColor borderTopStyle borderRightStyle borderBottomStyle borderLeftStyle borderTopLeftRadius borderTopRightRadius borderBottomRightRadius borderBottomLeftRadius textDecorationLine textDecorationColor textDecorationThickness textUnderlineOffset boxShadow overflow'.split(' ');
const rect=r=>[r.x,r.y,r.width,r.height];
const selector=e=>e.tagName.toLowerCase()+(e.id?'#'+e.id:'')+([...e.classList].slice(0,3).map(s=>'.'+s).join(''));
const visible=e=>e.checkVisibility({opacityProperty:true,visibilityProperty:true})&&e.getBoundingClientRect().width>0&&e.getBoundingClientRect().height>0;
const rgba=c=>{const v=c.match(/[\d.]+/g)?.map(Number)||[0,0,0,0];const g=Math.round(.2126*v[0]+.7152*v[1]+.0722*v[2]);return 'rgba('+g+', '+g+', '+g+', '+(v[3]??1)+')';};
const draw=async(e,kind,c,r)=>{
 const canvas=document.createElement('canvas');canvas.width=Math.max(1,Math.ceil(r[2]*3));canvas.height=Math.max(1,Math.ceil(r[3]*3));
 const ctx=canvas.getContext('2d');ctx.scale(canvas.width/r[2],canvas.height/r[3]);
 if(kind==='star'){
  ctx.fillStyle=rgba(c.color);ctx.font=(getComputedStyle(e,'::before').fontWeight||c.fontWeight)+' '+(getComputedStyle(e,'::before').fontSize||c.fontSize)+' '+getComputedStyle(e,'::before').fontFamily;ctx.textBaseline='middle';ctx.textAlign='center';ctx.fillText(JSON.parse(getComputedStyle(e,'::before').content),r[2]/2,r[3]/2+.4);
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

const artworkBounds=async(e,kind,c,r)=>{
 const [x,y,w,h]=r;
 if(w<1||h<1)return r;
 const scale=Math.min(3,1200/Math.max(w,h));
 const canvas=document.createElement('canvas');
 canvas.width=Math.ceil(w*scale);canvas.height=Math.ceil(h*scale);
 const ctx=canvas.getContext('2d',{willReadFrequently:true});
 ctx.scale(canvas.width/w,canvas.height/h);
 let image=e;
 if(e.localName==='svg'||kind==='mask'){
  image=new Image();
  image.src=await draw(e,kind,c,r); await image.decode();
  ctx.drawImage(image,0,0,w,h);
 }else if(e.naturalWidth&&e.naturalHeight){
  const match=c.objectPosition.match(/^(-?[\d.]+)(%|px) (-?[\d.]+)(%|px)$/);
  const ratio={contain:Math.min(w/e.naturalWidth,h/e.naturalHeight),cover:Math.max(w/e.naturalWidth,h/e.naturalHeight),none:1,'scale-down':Math.min(1,w/e.naturalWidth,h/e.naturalHeight)}[c.objectFit];
  const iw=ratio==null?w:e.naturalWidth*ratio,ih=ratio==null?h:e.naturalHeight*ratio;
  const dx=match?(match[2]==='%'?(w-iw)*Number(match[1])/100:Number(match[1])):(w-iw)/2;
  const dy=match?(match[4]==='%'?(h-ih)*Number(match[3])/100:Number(match[3])):(h-ih)/2;
  ctx.drawImage(e,dx,dy,iw,ih);
 }else return r;
 const pixels=ctx.getImageData(0,0,canvas.width,canvas.height).data;
 let left=canvas.width,top=canvas.height,right=-1,bottom=-1;
 for(let yy=0;yy<canvas.height;yy++)for(let xx=0;xx<canvas.width;xx++){
  if(pixels[(yy*canvas.width+xx)*4+3]<12)continue;
  left=Math.min(left,xx);top=Math.min(top,yy);right=Math.max(right,xx);bottom=Math.max(bottom,yy);
 }
 if(right<left)return null;
 return [x+left*w/canvas.width,y+top*h/canvas.height,(right-left+1)*w/canvas.width,(bottom-top+1)*h/canvas.height];
};

const list=[],media={},index=new Map(); const pageWidth=document.documentElement.scrollWidth,pageHeight=document.documentElement.scrollHeight;
const range=document.createRange(); const fontMetrics=document.createElement('canvas').getContext('2d');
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
      fontMetrics.font=c.fontWeight+' '+c.fontSize+' '+c.fontFamily;
   const metrics=fontMetrics.measureText(t);
   const baseline=run[0].r.y+(run[0].r.height+metrics.fontBoundingBoxAscent-metrics.fontBoundingBoxDescent)/2;
   chunks.push({text:t,rect:[run[0].r.x,run[0].r.y,right-run[0].r.x,run[0].r.height],alignment:c.textAlign,baseline});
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
 const clamp=parseInt(c.webkitLineClamp);
 const last=Number.isFinite(clamp)&&chunks.length>clamp?chunks[clamp-1]:c.textOverflow==='ellipsis'&&chunks[0]?.rect[0]+chunks[0]?.rect[2]>e.getBoundingClientRect().right?chunks[0]:null;
 if(last){
  const right=e.getBoundingClientRect().right-parseFloat(c.paddingRight)-parseFloat(c.borderRightWidth);
  const available=right-last.rect[0];
  fontMetrics.font=c.fontWeight+' '+c.fontSize+' '+c.fontFamily;
  const tracking=parseFloat(c.letterSpacing)||0;
  let visibleText=last.text.trimEnd();
  const width=value=>fontMetrics.measureText(value).width+tracking*value.length;
  while(visibleText.length&&width(visibleText+'…')>available)visibleText=visibleText.slice(0,-1).trimEnd();
  last.text=visibleText+'…';
  last.rect[2]=width(last.text);
  chunks.splice(chunks.indexOf(last)+1);
 }
 return chunks;
};
async function walk(e,section,parent=null){
 if(['script','style','noscript','source','template'].includes(e.localName) )return;
 const c=getComputedStyle(e),r=rect(e.getBoundingClientRect()),id=list.length; if(!visible(e)){ if(e.checkVisibility({opacityProperty:true,visibilityProperty:true})||c.display==='contents')for(const child of e.children)await walk(child,section,parent); return; }
 index.set(e,id);
 const s=Object.fromEntries(props.map(k=>[k,c[k]]));
  const tag=e.localName;
 if(r[0]>=pageWidth||r[1]>=pageHeight||r[0]+r[2]<=0||r[1]+r[3]<=0)return;
 const right=Math.min(pageWidth,r[0]+r[2]),bottom=Math.min(pageHeight,r[1]+r[3]);
 r[0]=Math.max(0,r[0]);r[1]=Math.max(0,r[1]);r[2]=right-r[0];r[3]=bottom-r[1];
 const data={id,parent,section,tag,selector:selector(e),rect:r,styles:s,lines:lines(e,c).filter(l=>l.rect[0]>=0&&l.rect[1]>=0&&l.rect[1]+l.rect[3]<=pageHeight+1&&(!['hidden','clip'].includes(c.overflow)||l.rect[1]+l.rect[3]/2<=r[1]+r[3]))};
 if(e.getAttribute('aria-label'))data.label=e.getAttribute('aria-label');
 if(tag==='a')data.href=e.getAttribute('href');
 if(tag==='img'){data.alt=e.alt;data.naturalSize=[e.naturalWidth,e.naturalHeight];}
 if(tag==='img')data.kind=e.classList.contains('hp-hero-wordmark')||e.classList.contains('bs-footer__wordmark')?'logo':'photo';
 if(tag==='svg')data.kind=/logo|brand-mark|wordmark/i.test(selector(e))?'logo':'svg';
 if((tag==='i'||[...e.classList].some(k=>k.startsWith('fa-')))&&getComputedStyle(e,'::before').content.length>2&&getComputedStyle(e,'::before').content.startsWith(String.fromCharCode(34)))data.kind='star';
 if(c.maskImage.startsWith('url('))data.kind=/logo|brand|wordmark/i.test(selector(e))?'logo':'mask';
 list.push(data);
 
 if(data.kind==='photo'&&/qr.code|qr-code|qrcode/i.test(e.className+' '+e.alt))data.kind='svg-image'; if(data.kind==='photo'&&/logo|wordmark|branding|brand-mark/i.test(e.className+' '+e.currentSrc+' '+e.alt))data.kind='logo';
 if(!data.kind&&c.backgroundImage.includes('url(')&&r[2]>=180&&r[3]>=90)data.backgroundPhoto=true; data.darkPhoto=!!e.closest('#home, #closing-cta, .usr-account-intro');
  if(['photo','logo'].includes(data.kind)){
  try {
   data.artRect=await artworkBounds(e,e.localName==='svg'?'svg':c.maskImage.startsWith('url(')?'mask':'image',c,r);
   if(!data.artRect)data.kind=null;
  } catch {data.artRect=r; data.artBoundsFallback=true;}
 }
 if(tag==='canvas'){
  try{
   const copy=document.createElement('canvas');copy.width=e.width;copy.height=e.height;
   const ctx=copy.getContext('2d');ctx.filter='grayscale(1)';ctx.drawImage(e,0,0);
   media[id]=copy.toDataURL();data.kind='chart';
  }catch{}
 }
 if(data.kind&&!['photo','logo','chart'].includes(data.kind)){try{media[id]=await draw(e,data.kind,c,r);}catch{data.kind=null;}}

 const extras=[];
 for(const name of ['::before','::after']){
  const p=getComputedStyle(e,name),content=p.content;
  if(p.display==='none'||p.visibility==='hidden'||Number(p.opacity)===0||!content?.startsWith('"'))continue;
  if(name==='::before'&&data.kind==='star')continue;
  if(content==='""'){
   const legend=!!e.closest('.dash-chart-legend'); const badge=e.classList.contains('d2-status')&&data.lines.length&&name==='::before';
   if(!legend&&!badge&&!(p.position==='absolute'&&e.matches('.booking-progress__item,.dest-explore-sort,.nav-link,.bk-eticket-perf,.hp-chapter-image')))continue;
   const left=parseFloat(p.left),right=parseFloat(p.right),top=parseFloat(p.top),bottom=parseFloat(p.bottom);
   const w=legend?parseFloat(p.width):(parseFloat(p.width)||r[2]-(left||0)-(right||0));
   const h=legend?parseFloat(p.borderTopWidth):(Number.isFinite(parseFloat(p.height))?parseFloat(p.height):r[3]-(top||0)-(bottom||0));
   const x=badge?data.lines[0].rect[0]-w-parseFloat(c.columnGap):r[0]+(legend?0:Number.isFinite(left)?left:r[2]-w-(right||0));
   const y=r[1]+(legend||badge?(r[3]-h)/2:Number.isFinite(top)?top:r[3]-h-(bottom||0));
   if(w<=0||h<0)continue;
   extras.push({rect:[x,y,w,h],styles:Object.fromEntries(props.map(k=>[k,p[k]]))});
  }else if(name==='::after'&&e.matches('.journal-faq__item summary')){
   const w=parseFloat(p.width),size=parseFloat(p.fontSize);
   data.lines.push({text:JSON.parse(content),rect:[r[0]+r[2]-w,r[1]+(r[3]-size)/2,w,size],alignment:'center',fontSize:size,color:p.color});
  }
 }
 if(extras.length)data.extras=extras;
 if(tag==='fieldset'){
  const legend=e.querySelector(':scope > legend');
  if(legend&&visible(legend))data.legendRect=rect(legend.getBoundingClientRect());
 }
 if(e.matches('.bk-eticket-header')&&e.parentElement.matches('.booking-flow__ticket')) data.topClipRadius=Math.max(0,parseFloat(getComputedStyle(e.parentElement).borderTopLeftRadius)-parseFloat(getComputedStyle(e.parentElement).borderTopWidth));

 if(['input','textarea','select'].includes(tag)){
    const transparentInk=rgba(c.webkitTextFillColor).endsWith(', 0)');
  const nativeDate=e.type==='date'&&!transparentInk;
  const rawValue=tag==='select'?e.selectedOptions[0]?.textContent.trim():e.type==='password'?(e.value?'':e.placeholder):transparentInk?'':e.value||e.placeholder;
  const t=nativeDate?(rawValue?rawValue.split('-').reverse().join('/'):'dd/mm/yyyy'):rawValue;
  if(nativeDate)data.calendar={x:r[0]+r[2]-Math.max(14,parseFloat(c.paddingRight))-15,y:r[1]+r[3]/2-6};
  if(tag==='textarea'&&c.resize!=='none')data.resizeGrip={x:r[0]+r[2],y:r[1]+r[3],mode:c.resize};
  if(tag==='textarea'&&t){
   const sample=document.createElement('div');
   const innerWidth=r[2]-parseFloat(c.paddingLeft)-parseFloat(c.paddingRight)-parseFloat(c.borderLeftWidth)-parseFloat(c.borderRightWidth);
   const left=r[0]+parseFloat(c.paddingLeft)+parseFloat(c.borderLeftWidth);
   const top=r[1]+parseFloat(c.paddingTop)+parseFloat(c.borderTopWidth);
   Object.assign(sample.style,{position:'absolute',visibility:'hidden',left:left+'px',top:top+'px',width:innerWidth+'px',fontFamily:c.fontFamily,fontSize:c.fontSize,fontWeight:c.fontWeight,lineHeight:c.lineHeight,letterSpacing:c.letterSpacing,whiteSpace:'pre-wrap',overflowWrap:'break-word'});
   sample.textContent=t; const ink=e.value?c.color:getComputedStyle(e,'::placeholder').color;
   document.body.append(sample);
   data.lines.push(...lines(sample,getComputedStyle(sample)).filter(l=>l.rect[1]+l.rect[3]<=r[1]+r[3]-parseFloat(c.paddingBottom)+1).map(l=>({...l,color:ink})));
   sample.remove();
  }else if(e.type==='file'&&r[2]>120){
   const font=parseFloat(c.fontSize);
   const y=r[1]+(r[3]-font)/2;
   const button=getComputedStyle(e,'::file-selector-button');
   const label='Choose File';
   const ctx=document.createElement('canvas').getContext('2d');
   ctx.font=button.fontWeight+' '+button.fontSize+' '+button.fontFamily;
   const width=ctx.measureText(label).width+parseFloat(button.paddingLeft)+parseFloat(button.paddingRight)+4;
   const left=r[0]+parseFloat(c.paddingLeft);
   data.fileButton={rect:[left,y-3,width,font+6],background:button.backgroundColor,border:button.borderTopColor};
   data.lines.push({text:label,rect:[left+parseFloat(button.paddingLeft)+2,y,width,font],alignment:'left'});
   data.lines.push({text:e.files?.[0]?.name||'No file chosen',rect:[left+width+6,y,r[2]-width-12,font],alignment:'left'});
  }else if(t&&r[2]>30&&!['hidden','file','radio','checkbox'].includes(e.type)){
   const x=r[0]+parseFloat(c.paddingLeft)+parseFloat(c.borderLeftWidth);
   const size=parseFloat(c.fontSize);
   const y=tag==='textarea'?r[1]+parseFloat(c.paddingTop):r[1]+(r[3]-size)/2;
   data.lines.push({text:t,rect:[x,y,r[2]-x+r[0]-parseFloat(c.paddingRight)-parseFloat(c.borderRightWidth),size],alignment:c.textAlign,color:!e.value&&e.placeholder?getComputedStyle(e,'::placeholder').color:c.color});
  }
  if(e===document.activeElement){
   const ring=[...c.boxShadow.matchAll(/(rgba?\([^)]+\))\s+0px\s+0px\s+0px\s+([\d.]+)px/g)].find(entry=>Number(entry[2])>0);
   if(ring&&Number(ring[2])>0)data.focusRing={color:ring[1],width:Number(ring[2])};
  }
  if(e.type==='checkbox'||e.type==='radio')data.control={type:e.type,checked:e.checked};
  if(tag==='select'&&(c.appearance!=='none'||c.backgroundImage.includes('url(')))data.control={type:'select'};
 }
  if(tag==='summary'&&c.display==='list-item'&&c.listStyleType!=='none'&&data.lines.length){
  data.summaryMarker={open:e.parentElement.open,x:r[0],y:r[1]+r[3]/2,size:Math.min(7,parseFloat(c.fontSize)*.48)};
 }
 if(e.classList.contains('hp-hero-scroll')){
  const p=getComputedStyle(e,'::after');
  data.pseudo={height:p.height,width:p.width,top:p.top,left:p.left,backgroundColor:p.backgroundColor,content:p.content};
 }
 if(tag!=='svg'){
  const children=[...e.children];
  if(children.some(child=>child.localName==='i'&&parseInt(getComputedStyle(child).zIndex)>0)&&children.some(child=>child.localName==='input')){
   children.sort((a,b)=>(parseInt(getComputedStyle(a).zIndex)||0)-(parseInt(getComputedStyle(b).zIndex)||0));
  }
  for(const child of children)if(child.id!=='siteHeader')await walk(child,section,id);
 }
}

await walk(document.body,'Page'); if(document.querySelector('#siteHeader'))await walk(document.querySelector('#siteHeader'),'Navigation');
for(const e of list.filter(e=>(e.kind==='photo'||e.backgroundPhoto)&&e.rect[2]>=350&&e.rect[3]>=96)){
 const [x,y,w,h]=e.rect;
 e.darkPhoto ||= /\.usr-account-intro(?:\.|$)/.test(e.selector)||list.some(n=>n.lines.length&&n.lines.some(l=>l.rect[0]>=x&&l.rect[1]>=y&&l.rect[1]+l.rect[3]<=y+h&&l.rect[0]<x+w-12)&&parseFloat(n.styles.fontSize)>=20&&n.styles.color.match(/[\d.]+/g)?.slice(0,3).every(v=>Number(v)>190));
}
const main=document.querySelector('main')||document.body;
const landmarks=[...main.querySelectorAll('section,article,table,form,figure,[class*="card"],[class*="panel"],tr'),...document.querySelectorAll('footer')].filter(visible).map(e=>({tag:e.localName,selector:selector(e),rect:rect(e.getBoundingClientRect())}));
return {source:{page:location.pathname,locale:document.documentElement.lang,viewport:[innerWidth,innerHeight],page:[document.documentElement.scrollWidth,document.documentElement.scrollHeight]},landmarks,elements:list,media};

};
















