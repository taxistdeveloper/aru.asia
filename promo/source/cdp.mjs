import {spawn} from 'node:child_process'; import {mkdtempSync,writeFileSync} from 'node:fs';
export async function launch(){
  const dir=mkdtempSync(process.env.W+'/prof-');
  const p=spawn('/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',['--headless=new','--remote-debugging-port=0','--user-data-dir='+dir,'--no-first-run','--hide-scrollbars','--mute-audio','--allow-file-access-from-files','--autoplay-policy=no-user-gesture-required','about:blank'],{stdio:['ignore','ignore','pipe']});
  const url=await new Promise(r=>{let b='';p.stderr.on('data',d=>{b+=d;const m=b.match(/ws:\/\/\S+/);if(m)r(m[0])})});
  const ws=new WebSocket(url); await new Promise(r=>ws.onopen=r);
  let id=0;const w=new Map(),ev=[];
  ws.onmessage=e=>{const m=JSON.parse(e.data);if(m.id){const [a,b]=w.get(m.id);w.delete(m.id);m.error?b(new Error(m.error.message)):a(m.result)}else ev.forEach(f=>f(m))};
  const raw=(method,params={},sessionId)=>new Promise((a,b)=>{w.set(++id,[a,b]);ws.send(JSON.stringify({id,method,params,sessionId}))});
  async function page(){
    const {targetId}=await raw('Target.createTarget',{url:'about:blank'});const {sessionId:s}=await raw('Target.attachToTarget',{targetId,flatten:true});
    const send=(m,q)=>raw(m,q,s);await send('Page.enable');await send('Runtime.enable');
    const pg={send,size:(width,height,deviceScaleFactor=1,mobile=false)=>send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor,mobile}),
      goto:async u=>{const l=new Promise(r=>{const f=m=>{if(m.sessionId===s&&m.method==='Page.loadEventFired'){ev.splice(ev.indexOf(f),1);r()}};ev.push(f)});await send('Page.navigate',{url:u});await l},
      eval:async x=>{const r=await send('Runtime.evaluate',{expression:x,awaitPromise:true,returnByValue:true,userGesture:true});if(r.exceptionDetails)throw new Error(r.exceptionDetails.exception?.description||r.exceptionDetails.text);return r.result.value},
      shot:async(file,o={})=>{const r=await send('Page.captureScreenshot',{format:'jpeg',quality:92,...o});const b=Buffer.from(r.data,'base64');if(file)writeFileSync(file,b);return b}};
    return pg}
  return {page,close:()=>{ws.close();p.kill()}}
}
