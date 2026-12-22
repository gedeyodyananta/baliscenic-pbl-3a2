
const {chromium}=require('playwright');
const fs=require('node:fs');
const path=require('node:path');
const extract=require('./dom.cjs');
const mobile=process.env.BALI_MOBILE==='1';
const viewport=mobile?{width:390,height:844}:{width:1440,height:900};
const protectedComponent=e=>e.kind==='photo'||e.kind==='logo'||['button','input','select','tr','summary'].includes(e.tag)||(e.tag==='p'&&parseFloat(e.styles.borderLeftWidth)>=1.5&&e.rect[3]<=240); const segment=mobile?{limit:780,target:690,min:260,tail:190,short:900}:{limit:1840,target:1570,min:650,tail:400,short:1840};
const root=process.env.BALI_BATCH_OUTPUT||path.resolve(__dirname,mobile?'../../wireframe-prototype-mobile':'../../wireframe-prototype');
const base=process.env.BALI_BATCH_URL||'http://127.0.0.1:8784';
const pages=fs.readFileSync(path.join(__dirname,'pages.psv'),'utf8').replace(/^\uFEFF/,'').trim().split(/\r?\n/).map(row=>row.split('|'));
function cuts(data){
 const height=data.source.page[1];
 if(height<=segment.short)return [0,height];
 const blockers=[...data.landmarks.filter(a=>a.rect[3]>=12&&a.rect[3]<segment.limit-35&&(['article','table','tr','figure','form'].includes(a.tag)||/\.(?:[\w-]+-)?card(?:\.|$)/.test(a.selector))),...data.elements.filter(e=>protectedComponent(e)||e.backgroundPhoto&&e.rect[3]<1400).map(e=>({rect:e.rect})),...data.elements.flatMap(e=>e.lines)];
 const breaks=[0];
 while(height-breaks.at(-1)>segment.limit){
  const start=breaks.at(-1);
  const preferred=[...data.landmarks,...blockers].flatMap(({rect:r})=>[Math.floor(r[1]-2),Math.ceil(r[1]+r[3]+2)]);
  const allowed=preferred.filter(y=>y>=start+segment.min&&y<=start+segment.limit&&height-y>=segment.tail&&!blockers.some(({rect:r})=>r[1]+1<y&&y<r[1]+r[3]-1));
  const safe=Array.from({length:segment.limit-segment.min+1},(_,i)=>start+segment.min+i).filter(y=>height-y>=segment.tail&&!blockers.some(({rect:r})=>r[1]+1<y&&y<r[1]+r[3]-1)); const extra=mobile&&!allowed.length&&!safe.length?Array.from({length:320},(_,i)=>start+segment.limit+1+i)
   .filter(y=>height-y>=segment.tail&&!blockers.some(({rect:r})=>r[1]+1<y&&y<r[1]+r[3]-1)):[];
  const best=(allowed.length?allowed:safe.length?safe:extra).sort((a,b)=>Math.abs(a-start-segment.target)-Math.abs(b-start-segment.target))[0];
  if(!best)break;
  breaks.push(best);
 }
 return [...breaks,height];
}
const decode=(data)=>Buffer.from(data.split(',').at(-1),'base64');
async function crop(page,img,bounds){
 return await page.evaluate(async({img,bounds})=>{
  const i=new Image();i.src=img;await i.decode();
  const c=document.createElement('canvas');
  return bounds.slice(1).map((end,index)=>{
   const y=bounds[index]*2;c.width=i.width;c.height=end*2-y;
   c.getContext('2d').drawImage(i,0,y,c.width,c.height,0,0,c.width,c.height);
   return c.toDataURL('image/png');
  });
 },{img,bounds});
}
async function main(){
 fs.mkdirSync(root,{recursive:true});
 const browser=await chromium.launch();
 try{
  const audit=process.env.BALI_WIREFRAME_AUDIT==='1'; const capture=new Set((process.env.BALI_BATCH_FILTER||'').split(',').filter(Boolean));
  const execute=async(group)=>{
   const context=await browser.newContext({viewport,isMobile:mobile,hasTouch:mobile,deviceScaleFactor:2,reducedMotion:'reduce'});
   await context.route('**/*',r=>{const u=new URL(r.request().url());return ['127.0.0.1','localhost','fonts.googleapis.com','fonts.gstatic.com','cdnjs.cloudflare.com','cdn.jsdelivr.net'].includes(u.hostname)?r.continue():r.abort();});
   const page=await context.newPage();
   const editor=await browser.newPage({viewport:{width:1440,height:900}});
   await editor.goto('http://127.0.0.1:8777');
   await editor.waitForFunction(()=>window.createWireframe);
   const results=[];
   let signedIn=false;
   for(const [index,p] of pages.entries()){
    const [category,role,slug,url,title]=p;
    if(category!==group||capture.size&&!capture.has(slug))continue;
    try{
     if(role==='admin'&&!signedIn&&process.env.BALI_QA_ADMIN_STATE){
      const state=JSON.parse(fs.readFileSync(process.env.BALI_QA_ADMIN_STATE));
      await context.addCookies(state.cookies);
      signedIn=true;
     }
     if(role!=='guest'&&!signedIn){
      await page.goto(base+(role==='admin'?'/admin/login':'/login'));
      await page.locator(role==='admin'?'#username':'#email').fill(role==='admin'?(process.env.BALI_ADMIN_USER||'visual.qa'):(process.env.BALI_CUSTOMER_USER||'visitorqa@example.test'));
      await page.locator('#password').fill(process.env[role==='admin'?'BALI_ADMIN_PASSWORD':'BALI_CUSTOMER_PASSWORD']||'');
      await Promise.all([page.waitForURL(u=>!u.pathname.endsWith('/login'),{timeout:8000}),page.locator('#password').press('Enter')]);
      signedIn=true;
     }
     const response=await page.goto(base+url,{waitUntil:'domcontentloaded',timeout:18000});
     if(response?.status()!==200||!response.headers()['content-type']?.includes('text/html')||new URL(page.url()).pathname!==url.split('?')[0])throw Error('HTTP '+response?.status()+' / redirected');
     await page.evaluate(async()=>{await document.fonts.ready;await Promise.race([Promise.all([...document.images].map(i=>{if(i.loading==='lazy')i.loading='eager';return i.decode().catch(()=>{});})),new Promise(r=>setTimeout(r,2200))]);});
     if(slug==='payment'&&!await page.locator('body.page-payment').count())throw Error('Payment state absent');
     if(slug==='e-ticket'&&!await page.locator('body.page-eticket').count())throw Error('Verified ticket state absent');
     const referenceName=String(index+1).padStart(2,'0')+'-'+slug;
     const referencePath=path.join(root,category,referenceName,'prototype',referenceName+'.png');
     const referenceTime=audit&&slug==='notifications'?fs.statSync(referencePath).mtimeMs:undefined;
     const raw=await page.evaluate(extract,{referenceTime});
     const [w,h]=raw.source.page;
     if(w!==viewport.width||h<viewport.height||!raw.elements.some(e=>e.lines.length))throw Error('Unexpected DOM dimensions or empty page '+w+'x'+h);
     const stem=String(index+1).padStart(2,'0')+'-'+slug;
     const parent=path.join(root,category,stem);
     const previous=audit?JSON.parse(fs.readFileSync(path.join(root,category+'-verification.json'))).find(e=>e.index===index):null;
     const prototype=audit?fs.readFileSync(path.join(parent,'prototype',stem+'.png')):await page.screenshot({fullPage:true,animations:'disabled'});
               const existingParts=audit&&!previous?.bounds?fs.readdirSync(path.join(parent,'prototype')).filter(f=>f.includes('-bagian-')).sort():[];
     const existingBounds=existingParts.reduce((steps,file)=>[...steps,steps.at(-1)+fs.readFileSync(path.join(parent,'prototype',file)).readUInt32BE(20)/2],[0]);
     let bounds=audit?(previous?.bounds||(existingParts.length?existingBounds:[0,h])):cuts(raw);
     const seamBlocked=y=>raw.elements.some(e=>{
      const r=e.artRect||e.rect;
      return (e.lines.some(l=>l.rect[1]+2<y&&l.rect[1]+l.rect[3]-2>y)||
       protectedComponent(e)&&r[1]+2<y&&r[1]+r[3]-2>y);
     });
     let recrop=false;
     if(audit){
      bounds=bounds.map((y,i,old)=>{
       if(!i||i===old.length-1||!seamBlocked(y))return y;
       const seamLimit=Math.max(segment.limit,old[i]-old[i-1],old[i+1]-old[i]); for(let d=1;d<=350;d++)for(const next of [y-d,y+d]){
        if(next<=old[i-1]||next>=old[i+1]||next-old[i-1]>seamLimit||old[i+1]-next>seamLimit||seamBlocked(next))continue;
        recrop=true;return next;
       }
       return y;
      });
     }
     if(audit&&raw.elements.some(e=>e.kind==='chart')){
      const assets=await editor.evaluate(async({src,charts})=>{
       const image=new Image();image.src=src;await image.decode();
       return charts.map(e=>{
        const [x,y,w,h]=e.rect;
        const canvas=document.createElement('canvas');
        canvas.width=Math.round(w*2);canvas.height=Math.round(h*2);
        const context=canvas.getContext('2d');context.filter='grayscale(1)';
        context.drawImage(image,x*2,y*2,w*2,h*2,0,0,canvas.width,canvas.height);
        return [e.id,canvas.toDataURL('image/png')];
       });
      },{src:'data:image/png;base64,'+prototype.toString('base64'),charts:raw.elements.filter(e=>e.kind==='chart')});
      for(const [id,image] of assets)raw.media[id]=image;
     }
     const scene=await editor.evaluate(raw=>window.createWireframe(raw).scene,raw);
     const count=await editor.evaluate(scene=>window.openWireframe(JSON.stringify(scene)),scene);
     if(count!==scene.elements.length)throw Error('Native scene element count mismatch');
     const exported=await editor.evaluate(()=>window.exportWireframe());
     const parsed=JSON.parse(exported.scene);
     if(parsed.type!=='excalidraw'||parsed.elements.length!==count)throw Error('Native export invalid');
     const shapes=new Map(parsed.elements.filter(e=>['Photo placeholder','Brand placeholder'].includes(e.customData?.kind)).map(e=>[e.customData.sourceId,e]));
     const missingAsset=raw.elements.some(e=>{
      if(!['photo','logo'].includes(e.kind)&&!e.backgroundPhoto)return false;
      const actual=shapes.get(e.id);
      return !actual||[actual.x,actual.y,actual.width,actual.height].some((v,i)=>Math.abs(v-(e.artRect||e.rect)[i])>.01);
     });
     if(missingAsset)throw Error('Missing or shifted image placeholder');
     const badStyle=parsed.elements.some(e=>e.roughness!==0||
      [e.strokeColor,e.backgroundColor].some(c=>c!=='transparent'&&!/^#([a-f0-9]{2})\1\1$/i.test(c)));
     if(badStyle)throw Error('Scene contains sketch or color styles');
     if(exported.bounds[0]!==w*2||exported.bounds[1]!==h*2)throw Error('Wireframe bounds '+exported.bounds+' vs '+w*2+','+h*2);
     if(prototype.readUInt32BE(16)!==w*2||prototype.readUInt32BE(20)!==h*2)throw Error('Prototype bounds mismatch');
     const differences={brandBounds:0,artworkBounds:0,icons:0,underlines:0};
     let changed=true;
     const expectedText=raw.elements.flatMap(e=>e.lines.map(l=>e.id+'|'+l.text));
     const foundText=new Map();
     for(const e of parsed.elements.filter(e=>e.type==='text')){
      const key=e.customData.sourceId+'|'+e.text;foundText.set(key,(foundText.get(key)||0)+1);
     }
     const missingText=expectedText.filter(key=>{const n=foundText.get(key)||0;if(n)foundText.set(key,n-1);return !n;}).length;
     const cutWarnings=bounds.slice(1,-1).filter(seamBlocked);
     if(audit){
      const old=JSON.parse(fs.readFileSync(path.join(parent,'wireframe',stem+'.excalidraw')));
      const kind=e=>e.customData?.kind;
      const signature=e=>JSON.stringify([e.type,e.x,e.y,e.width,e.height,e.strokeColor,e.backgroundColor,e.strokeWidth,e.points,e.text,e.opacity,e.fontSize,e.roundness]);
      changed=JSON.stringify(old.elements.map(signature))!==JSON.stringify(parsed.elements.map(signature))||
       JSON.stringify(Object.values(old.files).map(f=>f.dataURL))!==JSON.stringify(Object.values(parsed.files).map(f=>f.dataURL));
      for(const [label,name] of [['brandBounds','Brand placeholder'],['artworkBounds','Photo placeholder']]){
       const oldBySelector=new Map();
       for(const e of old.elements.filter(e=>kind(e)===name))oldBySelector.set(e.customData.sourceId,e);
       for(const e of parsed.elements.filter(e=>kind(e)===name)){
        const prior=oldBySelector.get(e.customData.sourceId);
        if(!prior||[e.x-prior.x,e.y-prior.y,e.width-prior.width,e.height-prior.height].some(v=>Math.abs(v)>.1))differences[label]++;
       }
      }
      differences.icons=parsed.elements.filter(e=>e.type==='image').length-old.elements.filter(e=>e.type==='image').length;
      differences.underlines=parsed.elements.filter(e=>kind(e)==='Text underline').length;
     }
     if(changed||recrop){
     for(const folder of audit&&!recrop?['wireframe']:['wireframe','prototype']){
      const dest=path.join(parent,folder);
      fs.mkdirSync(dest,{recursive:true});
      for(const file of fs.readdirSync(dest))if(file.startsWith(stem+'-bagian-')&&file.endsWith('.png'))fs.unlinkSync(path.join(dest,file));
     }
     fs.writeFileSync(path.join(parent,'wireframe',stem+'.excalidraw'),exported.scene);
     fs.writeFileSync(path.join(parent,'wireframe',stem+'.png'),decode(exported.png));
     if(!audit)fs.writeFileSync(path.join(parent,'prototype',stem+'.png'),prototype);
     if(bounds.length>2){
      for(const [name,img] of [['wireframe',exported.png],['prototype','data:image/png;base64,'+prototype.toString('base64')]]){
       if(audit&&!recrop&&name==='prototype')continue; const parts=await crop(editor,img,bounds);
       for(const [n,part] of parts.entries())fs.writeFileSync(path.join(parent,name,stem+'-bagian-'+String(n+1).padStart(2,'0')+'.png'),decode(part));
      }
     }
     }
     results.push({index,stem,h,count,bounds,audit:{changed,recrop,differences,missingText,cutWarnings,artBoundsFallback:raw.elements.filter(e=>e.artBoundsFallback).length}});
     console.log('OK',category,slug,h,bounds.join(','));
    }catch(err){console.log('SKIP',category,slug,err.message.split('\n')[0]);results.push({index,reason:err.message.split('\n')[0]});}
   }
   const report=path.join(root,group+'-verification.json');
   const old=(capture.size||audit)&&fs.existsSync(report)?JSON.parse(fs.readFileSync(report)):[];
   fs.writeFileSync(report,JSON.stringify([...old.filter(o=>!results.some(r=>r.index===o.index)),...results.map(result=>result.reason&&old.find(entry=>entry.index===result.index&&entry.stem)||result)],null,2));
   await editor.close();await context.close();
  };
  await Promise.all([...new Set(pages.filter(p=>!mobile||p[0]!=='03-Admin').map(p=>p[0]))].map(execute));
 }finally{await browser.close();}
}
main().catch(err=>{console.error(err.message);process.exitCode=1;});
















