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
  let audio=null, celebration=null, animation=0;
  const reduced=()=>window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function unlockAudio(){
    try{
      const Audio=window.AudioContext||window.webkitAudioContext;
      if(!Audio)return;
      if(!audio)audio=new Audio();
      if(audio.state==='suspended')audio.resume().catch(()=>{});
    }catch(_){}
  }
  function playCelebration(){
    try{
      if(!audio||audio.state!=='running')return;
      const t=audio.currentTime;
      // Original short celebratory arpeggio with a soft sparkle.
      [523.25,659.25,783.99,1046.5].forEach((frequency,i)=>{
        const osc=audio.createOscillator(),gain=audio.createGain(),start=t+i*.085;
        osc.type='sine';osc.frequency.value=frequency;
        gain.gain.setValueAtTime(.0001,start);
        gain.gain.exponentialRampToValueAtTime(.105,start+.018);
        gain.gain.exponentialRampToValueAtTime(.0001,start+.36);
        osc.connect(gain);gain.connect(audio.destination);osc.start(start);osc.stop(start+.38);
        osc.onended=()=>{osc.disconnect();gain.disconnect();};
      });
    }catch(_){}
  }
  function stopConfetti(){cancelAnimationFrame(animation);animation=0;if(celebration){celebration.remove();celebration=null;}}
  function burst(){
    stopConfetti();if(reduced())return;
    const layer=document.createElement('canvas');layer.className='celebration-canvas';layer.setAttribute('aria-hidden','true');
    const cw=window.innerWidth,ch=window.innerHeight,dpr=Math.min(window.devicePixelRatio||1,2);
    layer.width=Math.round(cw*dpr);layer.height=Math.round(ch*dpr);
    const c=layer.getContext('2d');if(!c)return;
    c.scale(dpr,dpr);document.body.append(layer);celebration=layer;
    const bounds=area.getBoundingClientRect(),ox=Math.min(cw-15,Math.max(15,bounds.left+bounds.width/2)),oy=Math.min(ch-15,Math.max(15,bounds.top+bounds.height/2));
    const colors=['#ffdc83','#fff4d8','#e74372','#8b65d3','#42cda0','#ff935e','#ffffff'];
    const particles=Array.from({length:105},(_,i)=>{const a=Math.random()*Math.PI*2,s=100+Math.random()*370;return{x:ox,y:oy,vx:Math.cos(a)*s,vy:Math.sin(a)*s-110,rot:Math.random()*6.28,spin:(Math.random()-.5)*12,size:4+Math.random()*7,color:colors[i%colors.length],round:i%5===0};});
    let lastTime=null,elapsed=0;
    function frame(now){
      if(celebration!==layer)return;
      const dt=lastTime===null?0:Math.min((now-lastTime)/1000,.04);lastTime=now;elapsed+=dt;
      c.clearRect(0,0,cw,ch);c.globalAlpha=Math.min(1,Math.max(0,(2.3-elapsed)/.6));
      for(const p of particles){p.vy+=480*dt;p.vx*=Math.pow(.985,dt*60);p.x+=p.vx*dt;p.y+=p.vy*dt;p.rot+=p.spin*dt;c.save();c.translate(p.x,p.y);c.rotate(p.rot);c.fillStyle=p.color;if(p.round){c.beginPath();c.arc(0,0,p.size*.55,0,Math.PI*2);c.fill();}else{c.fillRect(-p.size/2,-p.size/3,p.size,p.size*.65);}c.restore();}
      if(elapsed<2.3)animation=requestAnimationFrame(frame);else stopConfetti();
    }
    animation=requestAnimationFrame(frame);
  }
  function cover(){stopConfetti();clearTimeout(timer);clearInterval(ticker);clearTimeout(idle);timer=ticker=idle=null;active=null;last=null;done=false;marks=0;paint();canvas.hidden=false;widget.classList.remove('scratch-done');result.setAttribute('aria-hidden','true');access.hidden=false;progress.textContent='Desliza el dedo para descubrirlo de nuevo';}
  function armIdle(){clearTimeout(idle);idle=setTimeout(cover,delay);}
  const position=e=>{const r=canvas.getBoundingClientRect();return {x:(e.clientX-r.left)*w/r.width,y:(e.clientY-r.top)*h/r.height}};
  function erase(p){armIdle();ctx.globalCompositeOperation='destination-out';ctx.lineCap='round';ctx.lineJoin='round';ctx.lineWidth=63;ctx.beginPath();ctx.moveTo(last?last.x:p.x,last?last.y:p.y);ctx.lineTo(p.x,p.y);ctx.stroke();ctx.beginPath();ctx.arc(p.x,p.y,31.5,0,Math.PI*2);ctx.fill();last=p;}
  function reveal(){if(done)return;clearTimeout(idle);done=true;active=null;widget.classList.add('scratch-done','scratch-seen');result.removeAttribute('aria-hidden');access.hidden=true;canvas.hidden=true;burst();playCelebration();let deadline=Date.now()+delay;const tick=()=>{const left=Math.max(0,Math.ceil((deadline-Date.now())/1000));progress.textContent='Se vuelve a tapar en '+left+' s';};tick();ticker=setInterval(tick,250);timer=setTimeout(cover,delay);if(navigator.vibrate)navigator.vibrate(45);}
  function check(){if(done)return;let cleared=0,total=0;const data=ctx.getImageData(0,0,w,h).data;for(let y=4;y<h;y+=8)for(let x=4;x<w;x+=8){total++;if(data[(y*w+x)*4+3]<32)cleared++;}const percent=Math.round(cleared/total*100);progress.textContent=percent+' % descubierto';if(percent>=55)reveal();}
  canvas.addEventListener('pointerdown',e=>{if(done||active!==null||(e.pointerType==='mouse'&&e.button!==0))return;e.preventDefault();unlockAudio();active=e.pointerId;canvas.setPointerCapture(e.pointerId);last=null;erase(position(e));check();});
  canvas.addEventListener('pointermove',e=>{if(done||active!==e.pointerId)return;e.preventDefault();erase(position(e));if(++marks%8===0)check();});
  const stop=e=>{if(active!==e.pointerId)return;active=null;last=null;check();};
  canvas.addEventListener('pointerup',stop);canvas.addEventListener('pointercancel',stop);canvas.addEventListener('lostpointercapture',stop);
  access.addEventListener('click',()=>{unlockAudio();reveal();});
  document.addEventListener('visibilitychange',()=>{if(document.hidden)cover();});
  window.addEventListener('pagehide',cover);
});
