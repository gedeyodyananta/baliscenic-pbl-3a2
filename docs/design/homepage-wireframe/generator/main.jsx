
import React from 'react';
import {createRoot} from 'react-dom/client';
import {Excalidraw, loadFromBlob, exportToCanvas, serializeAsJSON} from '@excalidraw/excalidraw';
import '@excalidraw/excalidraw/index.css';
import {build} from './scene.js';

let mount=0; const root=createRoot(document.getElementById('root'));
window.createWireframe=(raw)=>build(raw);
window.openWireframe=async(json)=>{
 const data=await loadFromBlob(new Blob([json],{type:'application/vnd.excalidraw+json'}),null,null);
 return await new Promise(resolve=>root.render(<Excalidraw key={++mount} initialData={data} excalidrawAPI={api=>setTimeout(()=>{window.editor=api;resolve(api.getSceneElements().length)},900)} />));
};
window.exportWireframe=async()=>{
 const elements=window.editor.getSceneElements(),files=window.editor.getFiles();
 const appState={...window.editor.getAppState(),exportBackground:true,viewBackgroundColor:'#ffffff',exportWithDarkMode:false};
 const canvas=await exportToCanvas({elements,appState,files,exportPadding:0,getDimensions:(width,height)=>({width:Math.round(width*2),height:Math.round(height*2),scale:2})});
 return {png:canvas.toDataURL('image/png'),scene:serializeAsJSON(elements,appState,files,'local'),bounds:[canvas.width,canvas.height]};
};

