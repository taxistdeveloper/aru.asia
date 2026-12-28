// node render.mjs часть всего папка : кадры ролика
import {launch} from './cdp.mjs';const [,,k,n,out]=process.argv,b=await launch(),p=await b.page();await p.size(1080,1920,1);await p.goto('file://'+process.cwd()+'/index.html');await p.eval('ready');
const N=await p.eval('DUR*30');for(let i=Math.floor(N*k/n);i<Math.floor(N*(+k+1)/n);i++){await p.eval(`seek(${i/30})`);await p.shot(`${out}/${String(i).padStart(4,'0')}.jpg`,{quality:95})}b.close();process.exit(0)
