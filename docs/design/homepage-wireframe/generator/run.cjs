
const {chromium}=require('playwright');
const fs=require('node:fs'),path=require('node:path');
const output=path.resolve(__dirname,'..');
(async()=>{
 const raw=JSON.parse(fs.readFileSync('raw.json','utf8'));
 const b=await chromium.launch();
 const page=await b.newPage({viewport:{width:1440,height:900}});
 const issues=[];
 page.on('pageerror',e=>{issues.push(e.message);console.error(e.message)});
 await page.goto('http://127.0.0.1:8777/');
 await page.waitForFunction(()=>window.createWireframe,{},{timeout:60000});
 console.log('Creating elements'); const built=await page.evaluate(raw=>window.createWireframe(raw),raw);
 console.log('Opening scene'); const opened=await page.evaluate(json=>window.openWireframe(json),JSON.stringify(built.scene));
 if(opened!==built.scene.elements.length)throw Error('Open element count '+opened);
 console.log('Exporting scene'); const out=await page.evaluate(()=>window.exportWireframe());
 const scene=JSON.parse(out.scene);
 console.log('Reopening exported scene'); const finalOpened=await page.evaluate(json=>window.openWireframe(json),out.scene);
 if(finalOpened!==opened||issues.length)throw Error('Final reopen or console failure: '+JSON.stringify({finalOpened,opened,issues}));
 console.log({opened,finalOpened,bounds:out.bounds,files:Object.keys(scene.files).length,fits:built.fits,types:scene.elements.reduce((a,e)=>(a[e.type]=(a[e.type]||0)+1,a),{})});
 fs.mkdirSync(output,{recursive:true});
 fs.writeFileSync(path.join(output,'bali-scenic-homepage.excalidraw'),JSON.stringify(scene,null,2));
 fs.writeFileSync(path.join(output,'bali-scenic-homepage@2x.png'),Buffer.from(out.png.split(',')[1],'base64'));
 fs.copyFileSync('source.png',path.join(output,'homepage-reference-1440.png'));
 delete raw.media;
 fs.writeFileSync(path.join(output,'homepage-measurements.json'),JSON.stringify(raw,null,2));
 fs.writeFileSync('verify-summary.json',JSON.stringify({opened,finalOpened,bounds:out.bounds,issues,fits:built.fits},null,2));
 await b.close();
})().catch(e=>{console.error(e);process.exit(1)});



