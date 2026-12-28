import {launch} from './cdp.mjs';const b=await launch(),p=await b.page();await p.size(1080,1920,1);await p.goto('file://'+process.cwd()+'/index.html');await p.eval('ready');
await p.eval(`(async()=>{await seek(0);const ph=(src,x,y,s,r,z)=>'<div class="ph" style="left:'+x+'px;top:'+y+'px;transform-origin:50% 0;transform:rotate('+r+'deg) scale('+s+');z-index:'+z+'"><div><img src="seq/'+src+'.jpg"></div></div>';
document.body.insertAdjacentHTML('beforeend','<div class="s v" style="visibility:visible;z-index:99"><h1 style="top:268px;font-size:158px;line-height:1.02">Сайт<br>знакомств</h1>'+ph('eventm/060',-58,790,.74,-9,1)+ph('map/060',558,790,.74,9,1)+ph('datem/060',250,650,.82,0,2)+'<div class="dm" style="top:1772px;opacity:1">Люди, фото и события на экране демонстрационные</div></div>');
await Promise.all([...document.images].filter(i=>i.getAttribute('src')).map(i=>i.decode()))})()`);
await p.shot('../portfolio/cover.jpg',{quality:95});b.close();process.exit(0)
