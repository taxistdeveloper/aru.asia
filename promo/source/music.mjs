// Aru. Оригинальная музыка и звуки, всё синтезировано здесь: чужих записей нет
import {writeFileSync} from 'node:fs';
const R=44100,D=39,N=R*D,mk=()=>[new Float32Array(N),new Float32Array(N)];
const mus=mk(),drm=mk(),sfx=mk(),send=mk();let seed=7;const rnd=()=>{seed=(seed*16807)%2147483647;return seed/1073741823.5-1};
const hz=n=>440*2**((n-69)/12),tau=2*Math.PI;
function add(bus,t0,len,fn,pan=0,rv=0){const s=Math.round(t0*R),n=Math.round(len*R),l=Math.cos((pan+1)*Math.PI/4),r=Math.sin((pan+1)*Math.PI/4);for(let i=0;i<n&&s+i<N;i++){const v=fn(i/R,i);bus[0][s+i]+=v*l;bus[1][s+i]+=v*r;if(rv){send[0][s+i]+=v*l*rv;send[1][s+i]+=v*r*rv}}}
const env=(t,a,len,rel)=>Math.min(1,t/a)*Math.min(1,Math.max(0,(len-t)/rel));
// один полюс фильтра с меняющейся частотой
const lp=()=>{let y=0,z=0;return(x,f)=>{const k=1-Math.exp(-tau*f/R);y+=k*(x-y);z+=k*(y-z);return z}};
const saw=p=>2*(p-Math.floor(p+.5));
function pad(t,len,notes,g,cut=900){for(const [j,n] of notes.entries())for(const [d,p] of [[-.07,-.7],[.06,.7],[0,0]]){const f=hz(n+d),q=lp(),ph=j*.37+p;add(mus,t,len+.5,x=>.8*g*env(x,.25,len+.5,.6)*q(saw(f*x+ph),cut*(1+.25*Math.sin(x*1.3+j))),p,.35)}}
function pluck(t,n,g,pan=0){const f=hz(n);for(const [dt,k,p] of [[0,1,pan],[.375,.35,-pan||.5],[.75,.14,pan]])add(mus,t+dt,.7,x=>1.3*g*k*Math.min(1,x/.003)*Math.exp(-x*7)*(Math.sin(tau*f*x+1.6*Math.exp(-x*14)*Math.sin(tau*2*f*x))+.25*Math.sin(tau*3*f*x)*Math.exp(-x*18)),p,.3)}
function bell(t,n,g){const f=hz(n);add(mus,t,1.8,x=>1.2*g*Math.min(1,x/.004)*Math.exp(-x*2.6)*(Math.sin(tau*f*x)+.4*Math.exp(-x*5)*Math.sin(tau*2.01*f*x)+.12*Math.exp(-x*9)*Math.sin(tau*5.4*f*x)),.15,.6)}
function bass(t,len,n,g){const f=hz(n);add(mus,t,len,x=>g*env(x,.008,len,.06)*Math.tanh(1.5*(Math.sin(tau*f*x)+.35*Math.sin(tau*2*f*x)+.12*Math.sin(tau*3*f*x))))}

const kicks=[];function kick(t,g=.8){kicks.push(t);add(drm,t,.3,x=>g*Math.exp(-x*12)*Math.sin(tau*(52*x+88/36*(1-Math.exp(-x*36)))))}
// сердцебиение: два мягких удара
const heart=(t,g=.9)=>{for(const [d,k] of [[0,1],[.17,.62]])add(sfx,t+d,.32,x=>g*k*Math.min(1,x/.005)*Math.exp(-x*13)*Math.sin(tau*(46*x+40/22*(1-Math.exp(-x*22)))),0,.12)};
// щелчок пальцами вместо хлопка
function snap(t,g=.3,pan=.12){const q=lp();add(drm,t,.16,x=>{const v=rnd();return g*Math.exp(-x*55)*(v-q(v,1500))+g*.5*Math.exp(-x*70)*Math.sin(tau*1750*x)},pan,.45)}
function shaker(t,g=.05){let p=0;add(drm,t,.1,x=>{const v=rnd(),h=v-p;p=v;return g*h*Math.min(1,x/.018)*Math.exp(-x*42)},-.35)}
// электропиано и калимба
function rhodes(t,len,n,g,pan=0){const f=hz(n);add(mus,t,len+.4,x=>g*env(x,.004,len+.4,.35)*Math.exp(-x*1.5)*(1+.16*Math.sin(tau*4.6*x))*Math.sin(tau*f*x+1.1*Math.exp(-x*5)*Math.sin(tau*f*x)+.35*Math.exp(-x*22)*Math.sin(tau*9*f*x)),pan,.28)}
function kal(t,n,g,pan=0){const f=hz(n);add(mus,t,1.1,x=>g*Math.min(1,x/.002)*(Math.exp(-x*5.5)*Math.sin(tau*f*x)+.32*Math.exp(-x*17)*Math.sin(tau*2.92*f*x)+.12*Math.exp(-x*40)*Math.sin(tau*5.6*f*x)),pan,.4)}
function whoosh(t,g=.3,len=.7){const a=lp(),b=lp();add(sfx,t-.2,len,x=>{const u=x/len,s=Math.sin(Math.PI*Math.pow(u,.75));const f=500+2600*s,v=rnd();return g*s*s*1.8*(a(v,f)-b(v,f*.35))},0,.3)}
function riser(t,len,g){const a=lp(),b=lp();add(sfx,t,len,x=>{const u=x/len,v=rnd();return g*u*u*(a(v,500+6000*u*u)-b(v,300+1500*u))*1.8},0,.3)}
const boom=(t,g=.7)=>add(sfx,t,1.8,x=>g*Math.min(1,x/.004)*Math.exp(-x*2.8)*Math.sin(tau*(41*x+56/14*(1-Math.exp(-x*14)))),0,.3);
// нажатие: капля
const tapS=(t,g=.42)=>{add(sfx,t,.13,x=>g*Math.exp(-x*34)*Math.sin(tau*(520*x+900*x*x*4)),0,.3);add(sfx,t,.02,x=>g*.4*Math.exp(-x*300)*rnd())};
const key=(t,i)=>add(sfx,t,.05,x=>.24*Math.exp(-x*120)*(Math.sin(tau*(820+((i*7)%4)*70)*x)+.55*rnd()),((i*5)%3-1)*.22,.06);
// Соль, Ля, Фа#м, Сим: по такту, 2 с, с 4-й секунды
const CH=[{b:43,p:[59,62,66,69]},{b:45,p:[57,61,64,71]},{b:42,p:[57,61,64,69]},{b:47,p:[57,62,66,69]}];
const KA=[[78,null,81,83,null,81,78,null],[76,null,81,85,null,83,81,null],[73,null,76,81,null,78,76,null],[74,null,78,81,null,86,85,81]];
// вступление: два голоса сближаются по высоте вместе с точками и сходятся на 1,5 с
[[0,62,86],[.5,66,81],[1,69,76]].forEach(([t,a,b])=>{heart(t);kal(t,a,.2,-.7);kal(t,b,.2,.7)});riser(.7,.8,.22);
boom(1.5,.8);[50,57,62,66,69,73].forEach((n,i)=>rhodes(1.5+i*.012,2.3,n,.085,(i-2.5)*.2));[74,78,81,86].forEach((n,i)=>kal(1.5+i*.125,n,.15,(i-1.5)*.3));kal(2.25,90,.1);riser(2.9,1.1,.16);heart(3,.5);
for(let bar=0;bar<15;bar++){const t=4+bar*2,c=CH[bar%4],chat=t>=24&&t<30,full=t>=30,low=c.b>44?c.b-12:c.b;
 pad(t,2,c.p,chat?.05:.028,chat?800:1100);
 if(chat)c.p.forEach((n,i)=>rhodes(t+i*.02,1.9,n,.085,(i-1.5)*.3));
 else for(const [o,l] of [[0,.55],[.75,.4],[1.25,.6]])c.p.forEach((n,i)=>rhodes(t+o,l,n,.068,(i-1.5)*.3));
 if(t>=10||bar%2)KA[bar%4].forEach((n,i)=>n&&kal(t+i*.25,n-(chat?12:0),chat?.1:.13,i%2?.5:-.5));
 if(full)KA[bar%4].forEach((n,i)=>n&&i%3===0&&kal(t+i*.25+.125,n+12,.05,i%2?-.6:.6));
 if(chat)bass(t,1.9,low,.12);
 else{for(const [o,l,g] of [[0,.42,.2],[.625,.12,.13],[.75,.4,.17],[1.5,.22,.16],[1.75,.2,.13]])bass(t+o,l,o===1.75?low+7:low,g);
  for(let i=0;i<4;i++){kick(t+i*.5,t<10?.58:.76);if(t>=10||i%2)snap(t+i*.5,i%2?.34:0)}
  for(let i=0;i<16;i++)if(t>=10||i%2===0)shaker(t+i*.125,i%4===2?.09:.042)}}
for(let i=0;i<8;i++)snap(29+i*.125,.06+.025*i,(i%2?.4:-.4));riser(28,2,.26);for(const t of [9.75,15.75,19.75])snap(t,.24,-.3);riser(33,1,.16);
// финал: точки сходятся ещё раз
boom(34,.7);kick(34,.7);snap(34,.25);[[34,62,86],[34.5,66,81],[35,69,78]].forEach(([t,a,b])=>{heart(t,.6);kal(t,a,.15,-.7);kal(t,b,.15,.7)});
pad(34,1.5,[55,62,66,71],.035,1000);bass(34,1.4,43,.15);boom(35.5,.6);pad(35.5,3.2,[50,57,62,66,69],.045,1200);bass(35.5,3,38,.16);[62,66,69,73,76].forEach((n,i)=>rhodes(35.5+i*.03,3,n,.085,(i-2)*.25));[74,78,81,86,90].forEach((n,i)=>kal(35.5+i*.125,n,.14,(i-2)*.25));kal(37,85,.07);kal(37.5,86,.08);
// звуки под картинку
[4,10,16,20,24,30,34].forEach(t=>whoosh(t,.36));[[5,1.6,.12],[11,1.6,.12],[16.4,1.3,.12],[25.35,.8,.16]].forEach(([t,l,g])=>whoosh(t+.2,g,l));
[8,14,18,22,32].forEach(t=>{tapS(t);kal(t+.125,86,.06)});for(let i=0;i<25;i++)key(26+i*.125,i);
// реверберация
const rv=mk();for(const c of [0,1]){for(const [d,g] of [[1557,.84],[1617,.835],[1491,.845],[1422,.85],[1277,.86],[1356,.855]]){const L=d+c*23,b=new Float32Array(L);let y=0;for(let i=0,k=0;i<N;i++){const o=b[k];y=o*.7+y*.3;b[k]=send[c][i]+y*g;rv[c][i]+=o/6;k=k+1===L?0:k+1}}for(const L of [225+c*11,556+c*11]){const b=new Float32Array(L);for(let i=0,k=0;i<N;i++){const o=b[k],x=rv[c][i];b[k]=x+o*.5;rv[c][i]=o-x*.5;k=k+1===L?0:k+1}}}
// музыка приседает под бочку
const duck=new Float32Array(N).fill(1);for(const t of kicks){const s=Math.round(t*R);for(let i=0;i<R*.28&&s+i<N;i++)duck[s+i]=Math.min(duck[s+i],1-.42*Math.exp(-i/R*13))}
const buf=Buffer.alloc(44+N*4);buf.write('RIFF');buf.writeUInt32LE(36+N*4,4);buf.write('WAVEfmt ',8);buf.writeUInt32LE(16,16);buf.writeUInt16LE(1,20);buf.writeUInt16LE(2,22);buf.writeUInt32LE(R,24);buf.writeUInt32LE(R*4,28);buf.writeUInt16LE(4,32);buf.writeUInt16LE(16,34);buf.write('data',36);buf.writeUInt32LE(N*4,40);
let pk=0;for(let i=0;i<N;i++){const f=Math.min(1,(N-i)/(R*1.6));for(const c of [0,1]){const v=Math.tanh(1.05*((mus[c][i]+rv[c][i]*.9)*duck[i]+drm[c][i]*.8+sfx[c][i]))*f*.9;pk=Math.max(pk,Math.abs(v));buf.writeInt16LE(Math.round(v*32767),44+i*4+c*2)}}
writeFileSync('music.wav',buf);console.log('peak',pk.toFixed(3));
