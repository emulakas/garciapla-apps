document.addEventListener('click',async e=>{const b=e.target.closest('button');if(!b)return;if(b.dataset.confirm&&!confirm(b.dataset.confirm)){e.preventDefault();return;}if(b.dataset.copy){try{await navigator.clipboard.writeText(b.dataset.copy);b.textContent='Copiado';}catch{const i=b.parentElement.querySelector('input');i.focus();i.select();b.textContent='Seleccionado';}}});

/* Scratch-to-reveal: touch, mouse, pen, and accessible alternative. */
document.addEventListener('DOMContentLoaded',()=>{
  const widget=document.querySelector('.scratch-widget');
  if(!widget)return;
  const details=widget.querySelector('.scratch-fallback'),area=widget.querySelector('.scratch-area'),result=widget.querySelector('.scratch-result'),progress=widget.querySelector('.scratch-progress'),access=widget.querySelector('.scratch-access');
  const canvas=document.createElement('canvas');canvas.width=600;canvas.height=360;canvas.className='scratch-canvas';canvas.setAttribute('aria-hidden','true');
  const ctx=canvas.getContext('2d',{willReadFrequently:true});if(!ctx)return;
  const w=canvas.width,h=canvas.height;
  const foil=ctx.createLinearGradient(0,0,w,h);
  foil.addColorStop(0,'#a16a31');foil.addColorStop(.24,'#f8dca2');foil.addColorStop(.43,'#c89444');foil.addColorStop(.62,'#fff0c1');foil.addColorStop(1,'#b17c3c');
  function paint(){ctx.globalCompositeOperation='source-over';ctx.fillStyle=foil;ctx.fillRect(0,0,w,h);
  ctx.strokeStyle='#fff4cb88';ctx.lineWidth=2;ctx.strokeRect(17,17,w-34,h-34);
  ctx.fillStyle='#fffae4aa';
  for(let i=0;i<38;i++){const x=(i*173+43)%w,y=(i*137+31)%h;ctx.beginPath();ctx.arc(x,y,i%4===0?3:1.5,0,Math.PI*2);ctx.fill();}
  ctx.fillStyle='#593515';ctx.textAlign='center';ctx.font='bold 54px system-ui';ctx.fillText('✦',w/2,112);
  ctx.font='800 44px system-ui';ctx.fillText('RASCA AQUÍ',w/2,185);
  ctx.font='500 24px system-ui';ctx.fillText('Tu sorpresa está debajo',w/2,228);
  ctx.font='500 25px system-ui';ctx.fillText('✧  ✦  ✧',w/2,280);}
  paint();
  area.append(canvas);result.setAttribute('aria-hidden','true');details.open=true;widget.classList.add('scratch-ready');progress.hidden=false;access.hidden=false;progress.textContent='Desliza el dedo sobre la tarjeta dorada';
  let active=null,last=null,done=false,marks=0,timer=null,ticker=null,idle=null;
  const delay=5000;
  const media=widget.querySelector('.scratch-audio');
  let celebration=null,burstTimer=null,secondTimer=null,readyToReveal=false;
  function playCelebration(){
    if(!media)return;
    try{
      media.currentTime=0;
      const playback=media.play();
      if(playback&&typeof playback.catch==='function')playback.catch(()=>{});
    }catch(_){}
  }
  function stopConfetti(){
    clearTimeout(burstTimer);clearTimeout(secondTimer);burstTimer=secondTimer=null;
    if(celebration){celebration.remove();celebration=null;}
  }
  function addWave(layer,number){
    const wave=document.createElement('div');wave.className='festive-wave festive-wave-'+number;
    const label=document.createElement('span');label.className='festive-sparkle';label.textContent='✦  ✧  ✦';wave.append(label);
    for(let i=0;i<80;i++){
      const p=document.createElement('i');p.className='festive-piece festive-piece-'+((i+number*17)%64);wave.append(p);
    }
    layer.append(wave);
  }
  function burst(){
    stopConfetti();
    const layer=document.createElement('div');layer.className='festive-burst';layer.setAttribute('aria-hidden','true');
    document.body.append(layer);celebration=layer;
    addWave(layer,1);
    secondTimer=setTimeout(()=>{if(done&&celebration===layer)addWave(layer,2);},1000);
    burstTimer=setTimeout(stopConfetti,3800);
  }
  function cover(){stopConfetti();readyToReveal=false;clearTimeout(timer);clearInterval(ticker);clearTimeout(idle);timer=ticker=idle=null;active=null;last=null;done=false;marks=0;paint();canvas.hidden=false;widget.classList.remove('scratch-done');result.setAttribute('aria-hidden','true');access.hidden=false;progress.textContent='Desliza el dedo para descubrirlo de nuevo';}
  function armIdle(){clearTimeout(idle);idle=setTimeout(cover,delay);}
  const position=e=>{const r=canvas.getBoundingClientRect();return {x:(e.clientX-r.left)*w/r.width,y:(e.clientY-r.top)*h/r.height}};
  function erase(p){armIdle();ctx.globalCompositeOperation='destination-out';ctx.lineCap='round';ctx.lineJoin='round';ctx.lineWidth=112;ctx.beginPath();ctx.moveTo(last?last.x:p.x,last?last.y:p.y);ctx.lineTo(p.x,p.y);ctx.stroke();ctx.beginPath();ctx.arc(p.x,p.y,56,0,Math.PI*2);ctx.fill();last=p;}
  function reveal(){if(done)return;clearTimeout(idle);readyToReveal=false;done=true;active=null;widget.classList.add('scratch-done','scratch-seen');result.removeAttribute('aria-hidden');access.hidden=true;canvas.hidden=true;let deadline=Date.now()+delay;const tick=()=>{const left=Math.max(0,Math.ceil((deadline-Date.now())/1000));progress.textContent='Se vuelve a tapar en '+left+' s';};tick();ticker=setInterval(tick,250);timer=setTimeout(cover,delay);playCelebration();try{burst();}catch(_){}if(navigator.vibrate)navigator.vibrate(45);}
  function check(){if(done)return;let cleared=0,total=0;const data=ctx.getImageData(0,0,w,h).data;for(let y=4;y<h;y+=8)for(let x=4;x<w;x+=8){total++;if(data[(y*w+x)*4+3]<32)cleared++;}const percent=Math.round(cleared/total*100);progress.textContent=percent+' % descubierto';if(percent>=25){readyToReveal=true;progress.textContent='¡Suelta el dedo para descubrirlo!';}}
  canvas.addEventListener('pointerdown',e=>{if(done||active!==null||(e.pointerType==='mouse'&&e.button!==0))return;e.preventDefault();active=e.pointerId;try{canvas.setPointerCapture(e.pointerId);}catch(_){}last=null;erase(position(e));check();});
  canvas.addEventListener('pointermove',e=>{if(done||active!==e.pointerId)return;e.preventDefault();erase(position(e));if(++marks%3===0)check();});
  const stop=e=>{if(active!==e.pointerId)return;active=null;last=null;check();if(readyToReveal)reveal();};
  window.addEventListener('pointerup',stop,true);
  canvas.addEventListener('pointercancel',e=>{if(active===e.pointerId){active=null;last=null;armIdle();}});
  canvas.addEventListener('lostpointercapture',e=>{if(active===e.pointerId){active=null;last=null;armIdle();}});
  window.addEventListener('touchend',()=>{if(!done&&readyToReveal)reveal();},{capture:true,passive:true});
  access.addEventListener('click',reveal);
  document.addEventListener('visibilitychange',()=>{if(document.hidden)cover();});
  window.addEventListener('pagehide',cover);
});
