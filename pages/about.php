<?php require_once __DIR__.'/../config.php'; include __DIR__.'/../includes/header.php'; ?>
<style>
/* ── CANVAS NỀN 3D ── */
#fruit-canvas{position:fixed;top:0;left:0;width:100%;height:100%;z-index:-1;pointer-events:none;display:block;}

/* ── HERO ── */
.ab-hero{position:relative;border-radius:24px;overflow:hidden;padding:5rem 3rem 5rem;margin-bottom:3rem;min-height:480px;display:flex;align-items:center;}
.ab-hero-bg{position:absolute;inset:0;background:linear-gradient(135deg,#062c16 0%,#0d4a1f 45%,#1a6b2e 100%);}
.ab-hero-bg::after{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 60% 80% at 75% 50%,rgba(34,197,94,.18) 0%,transparent 70%);}
.ab-hero-content{position:relative;z-index:2;max-width:580px;}
.ab-badge{display:inline-flex;align-items:center;gap:.4rem;background:rgba(74,222,128,.12);border:1px solid rgba(74,222,128,.25);border-radius:999px;padding:.35rem 1rem;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#4ade80;margin-bottom:1.5rem;}
.ab-hero h1{font-size:clamp(2.2rem,5vw,3.8rem);font-weight:900;line-height:1.05;letter-spacing:-.03em;color:#fff;margin-bottom:1rem;}
.ab-hero h1 .hl{background:linear-gradient(90deg,#4ade80,#a3e635);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
.ab-hero p{color:rgba(255,255,255,.72);font-size:1.05rem;line-height:1.75;margin-bottom:2rem;max-width:480px;}
.ab-btns{display:flex;gap:.75rem;flex-wrap:wrap;}
.btn-ab-p{display:inline-flex;align-items:center;gap:.4rem;background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff;font-weight:700;font-size:.92rem;padding:.7rem 1.6rem;border-radius:999px;text-decoration:none;box-shadow:0 4px 20px rgba(34,197,94,.4);transition:all .25s;}
.btn-ab-p:hover{transform:translateY(-3px);box-shadow:0 8px 30px rgba(34,197,94,.55);color:#fff;}
.btn-ab-g{display:inline-flex;align-items:center;gap:.4rem;color:#fff;font-weight:600;font-size:.92rem;padding:.7rem 1.5rem;border-radius:999px;text-decoration:none;border:1.5px solid rgba(255,255,255,.3);transition:all .25s;}
.btn-ab-g:hover{border-color:#4ade80;background:rgba(74,222,128,.08);color:#4ade80;}

/* ── FLOATING FRUITS ── */
.fruit-float{position:absolute;right:0;top:0;bottom:0;width:45%;display:flex;align-items:center;justify-content:center;z-index:1;}
.fruit-orbit{position:relative;width:340px;height:340px;}
.f-center{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);font-size:5rem;filter:drop-shadow(0 0 30px rgba(34,197,94,.5));animation:pulse-fruit 3s ease-in-out infinite;}
.f-orbit{position:absolute;top:50%;left:50%;width:52px;height:52px;margin:-26px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.9rem;filter:drop-shadow(0 4px 12px rgba(0,0,0,.4));animation:orbit var(--spd,8s) linear infinite;}
.f-orbit:nth-child(2){--r:130px;--spd:9s;--deg:0deg;}
.f-orbit:nth-child(3){--r:130px;--spd:9s;--deg:120deg;}
.f-orbit:nth-child(4){--r:130px;--spd:9s;--deg:240deg;}
.f-orbit:nth-child(5){--r:85px;--spd:6s;--deg:60deg;}
.f-orbit:nth-child(6){--r:85px;--spd:6s;--deg:180deg;}
.f-orbit:nth-child(7){--r:85px;--spd:6s;--deg:300deg;}
@keyframes orbit{from{transform:rotate(var(--deg)) translateX(var(--r)) rotate(calc(-1*var(--deg)));}to{transform:rotate(calc(var(--deg)+360deg)) translateX(var(--r)) rotate(calc(-1*(var(--deg)+360deg)));}}
@keyframes pulse-fruit{0%,100%{transform:translate(-50%,-50%) scale(1);}50%{transform:translate(-50%,-50%) scale(1.08);}}

/* ── STATS ── */
.ab-stats{background:linear-gradient(135deg,#f0fdf4,#dcfce7);border-radius:20px;padding:3rem 2rem;margin-bottom:3rem;}
[data-theme=dark] .ab-stats{background:linear-gradient(135deg,#052e16,#064e2a);}
.ab-stats .row{display:grid;grid-template-columns:repeat(4,1fr);gap:1.5rem;text-align:center;}
@media(max-width:640px){.ab-stats .row{grid-template-columns:repeat(2,1fr);}.fruit-float{display:none;}.ab-hero{padding:3rem 1.5rem;}}
.s-num{font-size:2.8rem;font-weight:900;background:linear-gradient(135deg,#16a34a,#22c55e);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;line-height:1;margin-bottom:.3rem;}
.s-lbl{font-size:.82rem;color:var(--text-muted);font-weight:600;}

/* ── VALUES ── */
.ab-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1.5rem;margin-bottom:3rem;}
.v-card{background:var(--bg-card);border:1px solid var(--border);border-radius:18px;padding:1.75rem 1.5rem;text-align:center;transition:all .35s;position:relative;overflow:hidden;}
.v-card::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,var(--c1),var(--c2));opacity:0;transition:opacity .35s;border-radius:18px;}
.v-card:hover{transform:translateY(-8px) scale(1.02);box-shadow:0 20px 50px rgba(0,0,0,.15);border-color:transparent;}
.v-card:hover::before{opacity:1;}
.v-card:hover .v-icon,.v-card:hover .v-name,.v-card:hover .v-desc{position:relative;z-index:1;color:#fff!important;}
.v-icon{font-size:2.5rem;margin-bottom:1rem;display:block;transition:.3s;}
.v-name{font-size:1rem;font-weight:800;color:var(--text-heading);margin-bottom:.4rem;transition:.3s;}
.v-desc{font-size:.84rem;color:var(--text-muted);line-height:1.6;transition:.3s;}
.v-card:nth-child(1){--c1:#16a34a;--c2:#22c55e;}
.v-card:nth-child(2){--c1:#2563eb;--c2:#3b82f6;}
.v-card:nth-child(3){--c1:#d97706;--c2:#f59e0b;}
.v-card:nth-child(4){--c1:#dc2626;--c2:#ef4444;}

/* ── STORY ── */
.ab-story{display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:3rem;}
@media(max-width:640px){.ab-story{grid-template-columns:1fr;}}
.s-card{background:var(--bg-card);border:1px solid var(--border);border-radius:16px;padding:1.75rem;transition:all .3s;}
.s-card:hover{border-color:rgba(34,197,94,.3);box-shadow:0 12px 36px rgba(0,0,0,.1);transform:translateY(-4px);}
.s-card h3{font-size:1.1rem;font-weight:800;color:var(--text-heading);margin-bottom:.75rem;display:flex;align-items:center;gap:.5rem;}
.s-card p{font-size:.9rem;color:var(--text-muted);line-height:1.75;}

/* ── TIMELINE ── */
.ab-tl{margin-bottom:3rem;}
.tl-wrap{display:flex;flex-direction:column;gap:1rem;}
.tl-item{display:flex;gap:1.25rem;align-items:flex-start;padding:1.5rem;background:var(--bg-card);border:1px solid var(--border);border-radius:14px;transition:all .3s;}
.tl-item:hover{border-color:rgba(34,197,94,.25);transform:translateX(6px);box-shadow:0 8px 24px rgba(0,0,0,.08);}
.tl-dot{width:46px;height:46px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;}
.tl-body h4{font-size:1rem;font-weight:800;color:var(--text-heading);margin-bottom:.3rem;}
.tl-body p{font-size:.85rem;color:var(--text-muted);line-height:1.65;}

/* ── CERTS ── */
.ab-certs{display:flex;flex-wrap:wrap;gap:.75rem;margin-bottom:3rem;}
.cert{display:inline-flex;align-items:center;gap:.5rem;background:var(--bg-card);border:1.5px solid var(--border);border-radius:12px;padding:.65rem 1.1rem;font-size:.85rem;font-weight:600;color:var(--text-body);transition:all .25s;cursor:default;}
.cert:hover{border-color:var(--primary);box-shadow:0 0 0 3px rgba(34,197,94,.1);transform:translateY(-2px);}

/* ── CTA ── */
.ab-cta{background:linear-gradient(135deg,#062c16,#0d4a1f);border-radius:20px;padding:3.5rem 2.5rem;text-align:center;margin-bottom:2rem;position:relative;overflow:hidden;}
.ab-cta::before{content:'';position:absolute;width:400px;height:400px;border-radius:50%;background:rgba(34,197,94,.08);top:-150px;right:-100px;}
.ab-cta h3{font-size:clamp(1.6rem,3.5vw,2.4rem);font-weight:900;color:#fff;margin-bottom:.75rem;position:relative;}
.ab-cta p{color:rgba(255,255,255,.7);max-width:460px;margin:0 auto 2rem;line-height:1.7;position:relative;}
.ab-cta .ab-btns{justify-content:center;position:relative;}

/* ── FRUIT PARTICLES ── */
.fparticle{position:fixed;pointer-events:none;font-size:1.4rem;z-index:0;animation:fall linear forwards;opacity:0;}
@keyframes fall{0%{opacity:.8;transform:translateY(-5vh) rotate(0deg);}100%{opacity:0;transform:translateY(105vh) rotate(720deg);}}

/* ── SECTION HEADINGS ── */
.ab-sec-head{text-align:center;margin-bottom:2.5rem;}
.ab-sec-head h2{font-size:clamp(1.6rem,3vw,2.4rem);font-weight:900;color:var(--text-heading);letter-spacing:-.02em;}
.ab-sec-head h2 span{background:linear-gradient(90deg,#16a34a,#22c55e);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
.ab-sec-head p{color:var(--text-muted);margin-top:.5rem;font-size:.95rem;}

/* ── FADE IN ── */
.fi{opacity:0;transform:translateY(24px);transition:opacity .7s ease,transform .7s ease;}
.fi.vis{opacity:1;transform:translateY(0);}
</style>

<!-- HERO -->
<div class="ab-hero fi">
  <div class="ab-hero-bg"></div>
  <div class="ab-hero-content">
    <div class="ab-badge">🌿 Câu chuyện của chúng tôi</div>
    <h1>Phú Trung <span class="hl">Quả</span></h1>
    <p>Từ vùng đất Hưng Yên trù phú, chúng tôi mang đến những loại trái cây tươi ngon, sạch sẽ và đảm bảo chất lượng đến từng gia đình Việt.</p>
    <div class="ab-btns">
      <a href="<?=BASE_URL?>products.php" class="btn-ab-p">🛍️ Mua ngay</a>
      <a href="<?=BASE_URL?>contact.php" class="btn-ab-g"><i class="bi bi-telephone"></i> Liên hệ</a>
    </div>
  </div>
  <div class="fruit-float">
    <div class="fruit-orbit">
      <div class="f-center">🍊</div>
      <div class="f-orbit">🍇</div>
      <div class="f-orbit">🍉</div>
      <div class="f-orbit">🍋</div>
      <div class="f-orbit">🍎</div>
      <div class="f-orbit">🥭</div>
      <div class="f-orbit">🍓</div>
    </div>
  </div>
</div>

<!-- STATS -->
<div class="ab-stats fi">
  <div class="row">
    <div><div class="s-num" data-t="500">0</div><div class="s-lbl">+ Khách hàng tin dùng</div></div>
    <div><div class="s-num" data-t="50">0</div><div class="s-lbl">+ Loại trái cây</div></div>
    <div><div class="s-num" data-t="5">0</div><div class="s-lbl">+ Năm kinh nghiệm</div></div>
    <div><div class="s-num" data-t="98">0</div><div class="s-lbl">% Khách hàng hài lòng</div></div>
  </div>
</div>

<!-- STORY -->
<div class="ab-sec-head fi"><h2>Hành trình <span>của chúng tôi</span></h2></div>
<div class="ab-story">
  <div class="s-card fi">
    <h3><i class="bi bi-seedling" style="color:#22c55e"></i> Xuất phát điểm</h3>
    <p>Phú Trung Quả được thành lập với mong muốn mang lại nguồn trái cây tươi ngon, sạch sẽ từ những vùng trồng cây uy tín đến tay người tiêu dùng. Bắt đầu từ một gian hàng nhỏ tại Hưng Yên, chúng tôi dần mở rộng quy mô phục vụ khắp khu vực.</p>
  </div>
  <div class="s-card fi">
    <h3><i class="bi bi-shield-check" style="color:#3b82f6"></i> Cam kết chất lượng</h3>
    <p>Mỗi sản phẩm đều được tuyển chọn kỹ lưỡng từ các vùng nông sản đạt chuẩn VietGAP. Chúng tôi kiểm soát toàn bộ chuỗi cung ứng — từ vườn cây đến tay khách hàng — để đảm bảo độ tươi ngon và an toàn thực phẩm tuyệt đối.</p>
  </div>
</div>

<!-- VALUES -->
<div class="ab-sec-head fi"><h2>Giá trị <span>cốt lõi</span></h2></div>
<div class="ab-grid">
  <div class="v-card fi"><span class="v-icon">🌿</span><div class="v-name">Tươi &amp; Sạch</div><div class="v-desc">Thu hoạch và vận chuyển trong 24h, đảm bảo độ tươi ngon tối đa.</div></div>
  <div class="v-card fi"><span class="v-icon">🔬</span><div class="v-name">Chuẩn VietGAP</div><div class="v-desc">Không hóa chất, không tăng trưởng — kiểm định nghiêm ngặt từng lô hàng.</div></div>
  <div class="v-card fi"><span class="v-icon">⚡</span><div class="v-name">Giao Hàng Nhanh</div><div class="v-desc">Đội ngũ chuyên nghiệp, đóng gói bảo quản nhiệt độ chuẩn mực.</div></div>
  <div class="v-card fi"><span class="v-icon">❤️</span><div class="v-name">Tận Tâm Phục Vụ</div><div class="v-desc">Đổi trả linh hoạt 24h. Hỗ trợ 24/7 qua điện thoại và mạng xã hội.</div></div>
</div>

<!-- TIMELINE -->
<div class="ab-sec-head fi"><h2><span>Hành trình</span> phát triển</h2></div>
<div class="ab-tl">
  <div class="tl-wrap">
    <div class="tl-item fi"><div class="tl-dot" style="background:linear-gradient(135deg,#16a34a,#22c55e)">🌱</div><div class="tl-body"><h4>Khởi đầu khiêm tốn</h4><p>Gian hàng nhỏ tại Hưng Yên với niềm đam mê mang trái cây tươi sạch đến tay người tiêu dùng.</p></div></div>
    <div class="tl-item fi"><div class="tl-dot" style="background:linear-gradient(135deg,#2563eb,#3b82f6)">🏆</div><div class="tl-body"><h4>Đạt chuẩn VietGAP</h4><p>Toàn bộ chuỗi cung ứng được kiểm định, đảm bảo an toàn thực phẩm từ vườn đến tay khách hàng.</p></div></div>
    <div class="tl-item fi"><div class="tl-dot" style="background:linear-gradient(135deg,#d97706,#f59e0b)">🚀</div><div class="tl-body"><h4>Mở rộng thương hiệu</h4><p>Ra mắt nền tảng thương mại điện tử PhuTrung Fruit, phục vụ hàng trăm khách hàng toàn quốc mỗi ngày.</p></div></div>
    <div class="tl-item fi"><div class="tl-dot" style="background:linear-gradient(135deg,#7c3aed,#a855f7)">💎</div><div class="tl-body"><h4>Hôm nay &amp; tương lai</h4><p>Tiếp tục đổi mới trải nghiệm mua sắm và mở rộng danh mục sản phẩm cao cấp.</p></div></div>
  </div>
</div>

<!-- CERTS -->
<div class="ab-sec-head fi"><h2>Chứng nhận <span>&amp; Tiêu chuẩn</span></h2></div>
<div class="ab-certs fi">
  <div class="cert"><i class="bi bi-patch-check-fill" style="color:#22c55e"></i> VietGAP Certified</div>
  <div class="cert"><i class="bi bi-shield-fill-check" style="color:#3b82f6"></i> An toàn thực phẩm</div>
  <div class="cert"><i class="bi bi-award-fill" style="color:#f59e0b"></i> Hàng Việt Nam chất lượng cao</div>
  <div class="cert"><i class="bi bi-heart-fill" style="color:#ef4444"></i> Không hóa chất độc hại</div>
  <div class="cert"><i class="bi bi-truck" style="color:#8b5cf6"></i> Giao hàng đúng hẹn</div>
</div>

<!-- CTA -->
<div class="ab-cta fi">
  <h3>Sẵn sàng trải nghiệm? 🍊</h3>
  <p>Khám phá hàng trăm loại trái cây tươi ngon, chất lượng cao với giá hợp lý và giao hàng tận nhà.</p>
  <div class="ab-btns">
    <a href="<?=BASE_URL?>products.php" class="btn-ab-p">🛍️ Mua sắm ngay</a>
    <a href="<?=BASE_URL?>contact.php" class="btn-ab-g">💬 Liên hệ ngay</a>
  </div>
</div>

<script>
// ── FADE IN OBSERVER ──────────────────────────────────────────────
const obs=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting)e.target.classList.add('vis');}),{threshold:.12});
document.querySelectorAll('.fi').forEach(el=>obs.observe(el));

// ── COUNTER ──────────────────────────────────────────────────────
const cobs=new IntersectionObserver(es=>es.forEach(e=>{
  if(!e.isIntersecting)return;
  e.target.querySelectorAll('.s-num[data-t]').forEach(el=>{
    const tgt=+el.dataset.t,step=tgt/60;let cur=0;
    const iv=setInterval(()=>{cur+=step;if(cur>=tgt){cur=tgt;clearInterval(iv);}el.textContent=Math.floor(cur)+(tgt>=98?'%':'+');},22);
  });
  cobs.unobserve(e.target);
}),{threshold:.3});
const sEl=document.querySelector('.ab-stats');if(sEl)cobs.observe(sEl);

// ── FALLING FRUITS PARTICLES ──────────────────────────────────────
const fruits=['🍊','🍋','🍇','🍎','🥭','🍓','🍉','🍑','🫐','🥝'];
function spawnFruit(){
  const f=document.createElement('div');
  f.className='fparticle';
  f.textContent=fruits[Math.floor(Math.random()*fruits.length)];
  f.style.left=Math.random()*100+'vw';
  f.style.fontSize=(1+Math.random()*1.2)+'rem';
  f.style.animationDuration=(6+Math.random()*10)+'s';
  f.style.animationDelay=(Math.random()*4)+'s';
  f.style.opacity='0';
  document.body.appendChild(f);
  setTimeout(()=>f.remove(),(16000));
}
setInterval(spawnFruit,700);

// ── THREE.JS BG ───────────────────────────────────────────────────
const script=document.createElement('script');
script.src='https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js';
script.onload=()=>{
  const canvas=document.getElementById('fruit-canvas')||document.createElement('canvas');
  if(!canvas.id){canvas.id='fruit-canvas';document.body.appendChild(canvas);}
  const renderer=new THREE.WebGLRenderer({canvas,antialias:true,alpha:true});
  renderer.setSize(innerWidth,innerHeight);renderer.setPixelRatio(Math.min(devicePixelRatio,2));
  const scene=new THREE.Scene();
  const camera=new THREE.PerspectiveCamera(60,innerWidth/innerHeight,.1,200);
  camera.position.z=35;
  scene.add(new THREE.AmbientLight(0xffffff,.4));
  const pl1=new THREE.PointLight(0x22c55e,3,80);pl1.position.set(15,15,15);scene.add(pl1);
  const pl2=new THREE.PointLight(0xf97316,2,60);pl2.position.set(-15,-10,10);scene.add(pl2);
  // Spheres
  const cols=[0xff6600,0xff8800,0x22cc44,0xff4422,0xffcc00,0x9933cc,0xff5566,0x44cc44,0xff9933,0xffdd44,0x33aaff,0xff3388];
  const balls=cols.map((c,i)=>{
    const m=new THREE.Mesh(new THREE.SphereGeometry(.8+Math.random()*.8,24,24),new THREE.MeshStandardMaterial({color:c,emissive:c,emissiveIntensity:.18,roughness:.35,metalness:.1}));
    const ang=i/cols.length*Math.PI*2,r=8+Math.random()*10;
    m.position.set(Math.cos(ang)*r,Math.sin(ang)*r+(Math.random()-0.5)*5,-5-Math.random()*15);
    m.userData={ox:m.position.x,oy:m.position.y,s:.3+Math.random()*.5,ph:Math.random()*Math.PI*2};
    scene.add(m);return m;
  });
  // Particles
  const pc=1500,pos=new Float32Array(pc*3);
  for(let i=0;i<pc;i++){pos[i*3]=(Math.random()-.5)*80;pos[i*3+1]=(Math.random()-.5)*80;pos[i*3+2]=(Math.random()-.5)*40-15;}
  const pg=new THREE.BufferGeometry();pg.setAttribute('position',new THREE.BufferAttribute(pos,3));
  scene.add(new THREE.Points(pg,new THREE.PointsMaterial({size:.12,color:0x4ade80,transparent:true,opacity:.5})));
  let mx=0,my=0;
  window.addEventListener('mousemove',e=>{mx=(e.clientX/innerWidth-.5)*2;my=(e.clientY/innerHeight-.5)*2;});
  window.addEventListener('resize',()=>{camera.aspect=innerWidth/innerHeight;camera.updateProjectionMatrix();renderer.setSize(innerWidth,innerHeight);});
  const clk=new THREE.Clock();
  (function loop(){requestAnimationFrame(loop);
    const t=clk.getElapsedTime();
    balls.forEach(b=>{b.position.y=b.userData.oy+Math.sin(t*b.userData.s+b.userData.ph)*1.2;b.rotation.x=t*.25;b.rotation.z=t*.18;});
    camera.position.x+=(mx*2-camera.position.x)*.04;
    camera.position.y+=(-my*1.5-camera.position.y)*.04;
    pl1.position.x=Math.sin(t*.4)*18;pl1.position.y=Math.cos(t*.3)*12;
    renderer.render(scene,camera);
  })();
};
document.head.appendChild(script);
</script>

<?php include __DIR__.'/../includes/footer.php'; ?>
