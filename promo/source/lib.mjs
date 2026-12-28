import {launch} from './cdp.mjs';import {writeFileSync,mkdirSync} from 'node:fs';export const B='http://127.0.0.1:8099/',wait=m=>new Promise(r=>setTimeout(r,m));
export async function phone(dpr=3,login=true){const b=await launch(),p=await b.page();await p.size(390,844,dpr,false);await p.send('Emulation.setTouchEmulationEnabled',{enabled:true});await p.send('Emulation.setUserAgentOverride',{userAgent:'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36'});await p.send('Network.enable');await p.send('Animation.enable');
if(login)await p.send('Network.setCookie',{name:'remember_token',value:'promo1',url:B});
p.tap=async(x,y)=>{await p.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x,y}]});await p.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]})};
p.box=q=>p.eval(`(()=>{const r=(${q}).getBoundingClientRect();return [r.x+r.width/2,r.y+r.height/2,r.width,r.height]})()`);
p.errs=()=>0;return [b,p]}
