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
  ctx.fillStyle=foil;ctx.fillRect(0,0,w,h);
  ctx.strokeStyle='#fff4cb88';ctx.lineWidth=2;ctx.strokeRect(17,17,w-34,h-34);
  ctx.fillStyle='#fffae4aa';
  for(let i=0;i<38;i++){const x=(i*173+43)%w,y=(i*137+31)%h;ctx.beginPath();ctx.arc(x,y,i%4===0?3:1.5,0,Math.PI*2);ctx.fill();}
  ctx.fillStyle='#593515';ctx.textAlign='center';ctx.font='bold 54px system-ui';ctx.fillText('✦',w/2,112);
  ctx.font='800 44px system-ui';ctx.fillText('RASCA AQUÍ',w/2,185);
  ctx.font='500 24px system-ui';ctx.fillText('Tu sorpresa está debajo',w/2,228);
  ctx.font='500 25px system-ui';ctx.fillText('✧  ✦  ✧',w/2,280);
  area.append(canvas);result.setAttribute('aria-hidden','true');details.open=true;widget.classList.add('scratch-ready');progress.hidden=false;access.hidden=false;progress.textContent='Desliza el dedo sobre la tarjeta dorada';
  let active=null,last=null,done=false,marks=0;
  const position=e=>{const r=canvas.getBoundingClientRect();return {x:(e.clientX-r.left)*w/r.width,y:(e.clientY-r.top)*h/r.height}};
  function erase(p){ctx.globalCompositeOperation='destination-out';ctx.lineCap='round';ctx.lineJoin='round';ctx.lineWidth=63;ctx.beginPath();ctx.moveTo(last?last.x:p.x,last?last.y:p.y);ctx.lineTo(p.x,p.y);ctx.stroke();ctx.beginPath();ctx.arc(p.x,p.y,31.5,0,Math.PI*2);ctx.fill();last=p;}
  function reveal(){if(done)return;done=true;active=null;widget.classList.add('scratch-done');result.removeAttribute('aria-hidden');progress.textContent='¡Sorpresa descubierta!';access.hidden=true;canvas.remove();if(navigator.vibrate)navigator.vibrate(45);}
  function check(){if(done)return;let cleared=0,total=0;const data=ctx.getImageData(0,0,w,h).data;for(let y=4;y<h;y+=8)for(let x=4;x<w;x+=8){total++;if(data[(y*w+x)*4+3]<32)cleared++;}const percent=Math.round(cleared/total*100);progress.textContent=percent+' % descubierto';if(percent>=55)reveal();}
  canvas.addEventListener('pointerdown',e=>{if(done||active!==null||(e.pointerType==='mouse'&&e.button!==0))return;e.preventDefault();active=e.pointerId;canvas.setPointerCapture(e.pointerId);last=null;erase(position(e));check();});
  canvas.addEventListener('pointermove',e=>{if(done||active!==e.pointerId)return;e.preventDefault();erase(position(e));if(++marks%8===0)check();});
  const stop=e=>{if(active!==e.pointerId)return;active=null;last=null;check();};
  canvas.addEventListener('pointerup',stop);canvas.addEventListener('pointercancel',stop);canvas.addEventListener('lostpointercapture',stop);
  access.addEventListener('click',reveal);
});
