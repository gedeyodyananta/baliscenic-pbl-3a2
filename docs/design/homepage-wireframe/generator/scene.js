
export function build(raw){
 const elements=[],files={},fits=[];
 const sourceById=new Map(raw.elements.map(e=>[e.id,e]));
 const ctx=document.createElement('canvas').getContext('2d');
 let active,sequence=0;
 function gray(css){
  const v=css?.match(/[-\d.]+/g)?.map(Number);
  if(!v)return {color:'transparent',opacity:0};
  let g;
  if(css.startsWith('oklab')||css.startsWith('oklch'))g=255*(v[0]>.2069?1.055*(v[0]**1.25)-.055:12.92*v[0]**3);
  else g=(.2126*v[0]+.7152*v[1]+.0722*v[2])*(css.startsWith('color(srgb')?255:1);
  let byte=Math.max(0,Math.min(255,Math.round(g))).toString(16).padStart(2,'0');
  return {color:'#'+byte.repeat(3),opacity:Math.round((v[3]??1)*100)};
 }
 function groups(e){
  if(!e)return [];
  const a=[];
  for(let n=e;n;n=sourceById.get(n.parent)){
   if(['a','button','article','li','figure'].includes(n.tag)||n.selector.includes('.hp-review-card')||n.selector.includes('.hp-hero-location')||n.selector.startsWith('h')&&n.lines.length>1||n.selector.includes('.bs-footer__brand'))a.push('group-'+n.id);
  }
  return a;
 }
 function item(type,r,attrs){
  if(r[0]<-0.01||r[1]<-0.01||r[0]+r[2]>raw.source.page[0]+0.01||r[1]+r[3]>raw.source.page[1]+0.01)return; const [x,y,width,height]=r,id='bali-home-'+(++sequence);
  const key=active?.id;
  const data={sourceId:key,section:active?.section??'Page',sourceSelector:active?.selector,sourceRect:active?.rect,kind:attrs.kind??type};
  const {kind,metadata,...rest}=attrs;
  const el={type,id,x,y,width,height,angle:0,strokeColor:'transparent',backgroundColor:'transparent',fillStyle:'solid',strokeWidth:0,strokeStyle:'solid',roughness:0,opacity:100,groupIds:groups(active),frameId:null,roundness:null,seed:sequence*48271,version:1,versionNonce:sequence*16807,isDeleted:false,boundElements:null,updated:Date.now(),link:null,locked:false,index:null,customData:{...data,...metadata},...rest};
  elements.push(el);
 }
 function line(a,b,strokeColor,strokeWidth=1,opacity=100,kind='Border',strokeStyle='solid',group){
  const x=Math.min(a[0],b[0]),y=Math.min(a[1],b[1]),w=Math.abs(a[0]-b[0]),h=Math.abs(a[1]-b[1]);
  item('line',[x,y,w,h],{kind,strokeWidth,strokeStyle,strokeColor,opacity,points:[[a[0]-x,a[1]-y],[b[0]-x,b[1]-y]],lastCommittedPoint:null,startBinding:null,endBinding:null,startArrowhead:null,endArrowhead:null,...(group?{groupIds:group}:{})});
 }
 item('rectangle',[0,0,...raw.source.page],{kind:'Page bounds',backgroundColor:'#eeeeee',locked:true});
 function image(e){
  const fileId='bali-home-graphic-'+e.id;
  files[fileId]={id:fileId,mimeType:'image/png',dataURL:raw.media[e.id],created:Date.now(),lastRetrieved:Date.now()};
  item('image',e.rect,{kind:e.kind,fileId,status:'saved',scale:[1,1],crop:null,metadata:{alt:e.alt??e.label??''}});
 }
 function box(e){
  const s=e.styles,[x,y,w,h]=e.artRect||e.rect;
  const sourceGroup=groups(e);
  if(e.kind==='photo'||e.kind==='logo'||e.backgroundPhoto){
   const dark=e.darkPhoto||e.section==='Hero'||e.section==='Closing call to action';
   const rr=Math.min(w/2,h/2,parseFloat(s.borderTopLeftRadius)||0);
   const group=['photo-'+e.id,...sourceGroup];
   item('rectangle',e.artRect||e.rect,{kind:e.kind==='logo'?'Brand placeholder':'Photo placeholder',backgroundColor:dark?'#525252':'#dddddd',roundness:rr?{type:3,value:rr}:null,groupIds:group,metadata:{alt:e.alt,naturalSize:e.naturalSize,objectFit:s.objectFit,objectPosition:s.objectPosition,renderedAspectRatio:w/h}});
   const color=dark?'#818181':'#a0a0a0';
   const corner=rr>0?rr*(w+h-Math.sqrt(2*w*h))/(w*w+h*h):0;
   const dx=corner*w+.5,dy=corner*h+.5;
   line([x+dx,y+dy],[x+w-dx,y+h-dy],color,2,100,'Photo diagonals','solid',group);
   line([x+w-dx,y+dy],[x+dx,y+h-dy],color,2,100,'Photo diagonals','solid',group);
   return;
  }
  if(e.kind){image(e);return;}
  if((e.darkPhoto||e.section==='Hero'||e.section==='Closing call to action')&&e.rect[2]===raw.source.page[0]&&e.parent!==null&&s.position==='absolute')return;
  const fill=gray(s.backgroundColor);
  const sides=['Top','Right','Bottom','Left'].map(name=>({name,w:parseFloat(s['border'+name+'Width']),style:s['border'+name+'Style'],...(() => {const c=gray(s['border'+name+'Color']);return {color:c.color,a:c.opacity};})()}));
  const solid=sides.every(b=>b.w>0&&b.a===100&&b.color===sides[0].color&&b.w===sides[0].w&&b.style===sides[0].style);
  const radius=String(s.borderTopLeftRadius).endsWith('%')?parseFloat(s.borderTopLeftRadius)*Math.min(w,h)/100:parseFloat(s.borderTopLeftRadius);
  if(e.legendRect&&solid){
   const border=sides[0], inset=border.w/2;
   const [legendX,legendY,legendWidth,legendHeight]=e.legendRect;
   const top=Math.max(y+inset,legendY+legendHeight/2);
   const height=y+h-inset-top,width=w-border.w;
   const rad=Math.min(radius,Math.min(width,height)/2);
   const leftGap=Math.max(rad,legendX-x-inset),rightGap=Math.min(width-rad,legendX+legendWidth-x-inset);
   const corners=[];
   for(const [cx,cy,first] of [[width-rad,rad,-Math.PI/2],[width-rad,height-rad,0],[rad,height-rad,Math.PI/2],[rad,rad,Math.PI]]){
    for(let i=0;i<=10;i++){
     const angle=first+i*Math.PI/20;
     corners.push([cx+rad*Math.cos(angle),cy+rad*Math.sin(angle)]);
    }
   }
   const data={lastCommittedPoint:null,startBinding:null,endBinding:null,startArrowhead:null,endArrowhead:null};
   const bounds=[x+inset,top,width,height];
   if(fill.opacity)item('line',bounds,{...data,kind:'Fieldset surface',backgroundColor:fill.color,strokeColor:fill.color,strokeWidth:.25,opacity:fill.opacity,points:[...corners,corners[0]]});
   item('line',bounds,{...data,kind:'Fieldset border',strokeColor:border.color,strokeWidth:border.w,points:[[rightGap,0],...corners,[leftGap,0]]});
  }else if(e.topClipRadius&&fill.opacity===100){
   const rad=e.topClipRadius,points=[];
   for(const [cx,first] of [[rad,Math.PI],[w-rad,1.5*Math.PI]])for(let i=0;i<=10;i++){
    const angle=first+i*Math.PI/20;
    points.push([cx+rad*Math.cos(angle),rad+rad*Math.sin(angle)]);
   }
   points.push([w,h],[0,h],points[0]);
   item('line',[x,y,w,h],{kind:'Clipped header surface',backgroundColor:fill.color,strokeColor:fill.color,strokeWidth:.25,points,lastCommittedPoint:null,startBinding:null,endBinding:null,startArrowhead:null,endArrowhead:null});
  }else if(radius>=h/2&&w>h+.05&&(fill.opacity===100||solid)){
   const rad=h/2;
   const points=[];
   for(const [cx,first] of [[w-rad,-Math.PI/2],[rad,Math.PI/2]]){
    for(let i=0;i<=16;i++){
     const angle=first+i*Math.PI/16;
     points.push([cx+rad*Math.cos(angle),rad+rad*Math.sin(angle)]);
    }
   }
   points.push(points[0]);
   item('line',[x,y,w,h],{kind:'Rounded pill',backgroundColor:fill.opacity?fill.color:'transparent',strokeColor:solid?sides[0].color:fill.color,strokeWidth:solid?sides[0].w:.25,points,lastCommittedPoint:null,startBinding:null,endBinding:null,startArrowhead:null,endArrowhead:null});
  }else if(fill.opacity||solid){
   const stroke=solid?sides[0]:null;
   const inset=stroke?stroke.w/2:0;
   const shape=radius>=Math.min(w,h)/2&&Math.abs(w-h)<.05?'ellipse':'rectangle';
   item(shape,[x+inset,y+inset,w-2*inset,h-2*inset],{backgroundColor:fill.opacity?fill.color:'transparent',opacity:fill.opacity||100,strokeWidth:stroke?.w??0,strokeColor:stroke?.color??'transparent',strokeStyle:stroke?.style==='dashed'?'dashed':'solid',roundness:radius&&shape==='rectangle'?{type:3,value:radius}:null,kind:e.tag==='a'||e.tag==='button'?'Control surface':'Surface'});
  }
  const uniformTranslucentStroke=sides[0].a>0&&sides[0].a<100&&radius>0&&sides.every(b=>b.w>0&&b.w===sides[0].w&&b.a===sides[0].a&&b.color===sides[0].color&&b.style===sides[0].style);
  if(uniformTranslucentStroke){
   const stroke=sides[0],inset=stroke.w/2;
   item('rectangle',[x+inset,y+inset,w-2*inset,h-2*inset],{kind:'Rounded border',strokeColor:stroke.color,strokeWidth:stroke.w,strokeStyle:stroke.style==='dashed'?'dashed':'solid',opacity:stroke.a,roundness:{type:3,value:radius}});
  }
  if(!solid&&!uniformTranslucentStroke)for(const b of sides){
   if(!b.w||!b.a)continue;
   const d=b.w/2;
   const segments={Top:[[x,y+d],[x+w,y+d]],Right:[[x+w-d,y],[x+w-d,y+h]],Bottom:[[x,y+h-d],[x+w,y+h-d]],Left:[[x+d,y],[x+d,y+h]]};
   line(...segments[b.name],b.color,b.w,b.a,'Border',b.style==='dashed'?'dashed':'solid');
  }
  if(e.pseudo?.content==='""'){
   const c=gray(e.pseudo.backgroundColor);
   item('rectangle',[x,y,parseFloat(e.pseudo.width),parseFloat(e.pseudo.height)],{kind:'Scroll indicator highlight',backgroundColor:c.color,opacity:c.opacity});
  }
 }
 function text(e){
  const s=e.styles;
  const baseFont=parseFloat(s.fontSize);
  const baseLineHeight=parseFloat(s.lineHeight)||baseFont*1.2;
  const measured=(t,size)=>{ctx.font=size+'px Helvetica, Arial, sans-serif';return ctx.measureText(t).width;};
  for(const l of e.lines){
   const font=l.fontSize||baseFont,lh=l.fontSize?font*1.12:baseLineHeight;
   const color=gray(l.color||s.color);
   const [x,y,w,h]=l.rect;
   const alignment=l.alignment==='center'?'center':['end','right'].includes(l.alignment)?'right':'left';
   let maxWidth=alignment==='left'?e.rect[0]+e.rect[2]-x:alignment==='right'?x+w-e.rect[0]:Math.min(x+w/2-e.rect[0],e.rect[0]+e.rect[2]-(x+w/2))*2;
   const others=raw.elements.filter(n=>n.parent===e.parent&&n.id!==e.id).flatMap(n=>n.lines);
   for(const q of others){
    if(Math.abs(q.rect[1]+q.rect[3]/2-y-h/2)>Math.min(q.rect[3],h)*.42)continue;
    if(q.rect[0]>=x+w-.05)maxWidth=Math.min(maxWidth,q.rect[0]-x-1);
   }
   if(e.tag==='a'||e.tag==='button'){
    if(alignment==='center'||s.textAlign==='center')maxWidth=Math.min(maxWidth,e.rect[2]-parseFloat(s.paddingLeft)-parseFloat(s.paddingRight));
   }
   maxWidth=Math.max(w,maxWidth); if(e.tag==='h2'&&e.section!=='Closing call to action'&&alignment==='left')maxWidth=Math.max(maxWidth,Math.min(1248,1344-x));
   const fallbackWidth=measured(l.text,font);
   const size=fallbackWidth>maxWidth+.25?font*(maxWidth/fallbackWidth):font;
   if(size!==font)fits.push({source:e.id,text:l.text,sourceSize:font,size});
   const width=measured(l.text,size);
   const tx=alignment==='center'?x+(w-width)/2:alignment==='right'?x+w-width:x;
      // Excalidraw 0.18 calculates the Helvetica baseline from bundled font metrics.
   const baselineOffset=lh/2+size*(1577-471)/(2*2048);
   const ty=Number.isFinite(l.baseline)?l.baseline-baselineOffset:y+(h-lh)/2;
   item('text',[tx,ty,width,lh],{kind:'Text',strokeColor:color.color,opacity:color.opacity,strokeWidth:1,fontSize:size,fontFamily:2,text:l.text,originalText:l.text,textAlign:'left',verticalAlign:'top',containerId:null,autoResize:true,lineHeight:lh/size,metadata:{sourceTextRect:l.rect,alignment,fontFamily:s.fontFamily,fontSize:font,fontWeight:s.fontWeight,lineHeight:s.lineHeight,letterSpacing:s.letterSpacing}}); if(s.textDecorationLine.includes('underline')){const u=gray(s.textDecorationColor);const uy=y+h-1+(parseFloat(s.textUnderlineOffset)||0);line([x,uy],[x+w,uy],u.color,parseFloat(s.textDecorationThickness)||1,u.opacity,'Text underline');}
  }
 }
 const wordmark=raw.elements.find(e=>e.selector.includes('hp-hero-wordmark'));
 for(const e of raw.elements){
  if(e===wordmark)continue;
  active=e;
  if(e.focusRing){
   const [x,y,w,h]=e.rect,{width,color}=e.focusRing;
   const grayRing=gray(color), radius=(parseFloat(e.styles.borderTopLeftRadius)||0)+width/2;
   item('rectangle',[x-width/2,y-width/2,w+width,h+width],{kind:'Focus ring',strokeColor:grayRing.color,strokeWidth:width,opacity:grayRing.opacity,roundness:{type:3,value:radius}});
  }
  box(e);
  for(const extra of e.extras||[])box({rect:extra.rect,styles:extra.styles,tag:'pseudo',selector:'',lines:[],section:e.section,id:e.id});
  if(e.calendar){
   const {x,y}=e.calendar,color=gray(e.styles.color).color;
   item('rectangle',[x,y+1,11,10],{kind:'Calendar control',strokeColor:color,strokeWidth:1,roundness:{type:3,value:1}});
   line([x,y+4],[x+11,y+4],color);
   for(const offset of [2.5,8.5])line([x+offset,y],[x+offset,y+3],color);
  }
  if(e.resizeGrip){
   const {x,y}=e.resizeGrip;
   for(const d of [3,6])line([x-d-2,y-2],[x-2,y-d-2],'#8d8d8d',.8,100,'Textarea resize grip');
  }
  if(e.control){
   const [x,y,w,h]=e.rect;
   const color=gray(e.styles.color).color;
   if(e.control.type==='select'){
    line([x+w-19,y+h/2-2],[x+w-15,y+h/2+2],color);
    line([x+w-15,y+h/2+2],[x+w-11,y+h/2-2],color);
   }else{
    item(e.control.type==='radio'?'ellipse':'rectangle',[x,y,w,h],{kind:'Input control',backgroundColor:'#ffffff',strokeColor:'#666666',strokeWidth:1});
        if(e.control.checked){
     if(e.control.type==='radio')item('ellipse',[x+w*.25,y+h*.25,w*.5,h*.5],{kind:'Selected radio',backgroundColor:'#333333'});
     else{
      item('rectangle',[x,y,w,h],{kind:'Selected checkbox',backgroundColor:'#3e3e3e',roundness:{type:3,value:2}});
      line([x+w*.24,y+h*.49],[x+w*.43,y+h*.68],'#ffffff',1.5);
      line([x+w*.43,y+h*.68],[x+w*.76,y+h*.32],'#ffffff',1.5);
     }
    }
   }
  }
  if(e.fileButton){
   item('rectangle',e.fileButton.rect,{kind:'File picker button',backgroundColor:gray(e.fileButton.background).color,strokeColor:gray(e.fileButton.border).color,strokeWidth:1,roundness:{type:3,value:2}});
  }
  if(e.summaryMarker){
   const {open,x,y,size}=e.summaryMarker,color=gray(e.styles.color).color;
   if(open){line([x,y-2],[x+size/2,y+2],color,1.3);line([x+size/2,y+2],[x+size,y-2],color,1.3);}
   else{line([x+1,y-size/2],[x+size-1,y],color,1.3);line([x+size-1,y],[x+1,y+size/2],color,1.3);}
  }
  text(e);
 }
 active=wordmark;
 if(wordmark)box(wordmark);
 return {fits,scene:{type:'excalidraw',version:2,source:'https://excalidraw.com',elements,appState:{viewBackgroundColor:'#ffffff',gridSize:null},files}};
}


















