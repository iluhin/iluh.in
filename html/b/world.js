// iluh.in scroll world: one persistent Three.js scene, native scroll as the conductor.
// World bible: polar night, brushed-steel monolith of the "in" logo, one electric-blue light (the logo cube),
// aurora in the same blue family, slow snow. Units are metres; the monolith is ~7.5 m tall.
import * as THREE from "three";
import { RoomEnvironment } from "three/addons/environments/RoomEnvironment.js";
import { EffectComposer } from "three/addons/postprocessing/EffectComposer.js";
import { RenderPass } from "three/addons/postprocessing/RenderPass.js";
import { UnrealBloomPass } from "three/addons/postprocessing/UnrealBloomPass.js";
import { OutputPass } from "three/addons/postprocessing/OutputPass.js";

const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
const coarse = matchMedia("(pointer: coarse)").matches;
const NIGHT = 0x05070c;
const BLUE = 0x3d6bff;

// ---------- chapter ledger (camera endpoints + world state) ----------
// cube = emissive strength of the logo cube, glow = its point light, aurora/portrait = 0..1 opacity
const CHAPTERS = [
  { id: "hero",     pos: [-7.2, 4.0, 15.5], tgt: [-6.0, 4.3, 0],    fov: 38, fog: 0.030, key: 2.4, cube: 1.2, glow: 6,  aurora: 0.45, portrait: 0.7, svc: 0 },
  { id: "path",     pos: [8.6, 1.3, 6.8],   tgt: [-0.4, 4.8, -1.2], fov: 34, fog: 0.032, key: 1.7, cube: 0.9, glow: 4,  aurora: 0.25, portrait: 0.35, svc: 0 },
  { id: "craft",    pos: [-6.5, 5.0, 12.5], tgt: [3.6, 4.0, 0],    fov: 36, fog: 0.030, key: 1.9, cube: 1.0, glow: 5,  aurora: 0.3,  portrait: 0.0, svc: 1 },
  { id: "works",    pos: [6.0, 3.2, 5.2],   tgt: [10.5, 3.0, -4],   fov: 40, fog: 0.026, key: 2.0, cube: 0.8, glow: 3,  aurora: 0.35, portrait: 0.0, svc: 0 },
  { id: "works2",   pos: [24.0, 3.4, 5.4],  tgt: [27.0, 3.0, -4],   fov: 40, fog: 0.026, key: 2.0, cube: 0.8, glow: 3,  aurora: 0.4,  portrait: 0.0, svc: 0 },
  { id: "thoughts", pos: [-9.0, 11.5, 36],  tgt: [8.0, 5.0, -20],   fov: 46, fog: 0.012, key: 1.2, cube: 1.4, glow: 8,  aurora: 1.0,  portrait: 0.0, svc: 0 },
  { id: "contact",  pos: [1.0, 5.9, 4.6],   tgt: [-1.2, 5.75, 0],   fov: 30, fog: 0.028, key: 1.0, cube: 4.2, glow: 26, aurora: 0.55, portrait: 0.0, svc: 0 },
];
// portrait screens: pull the camera back and centre the subject instead of an arbitrary crop
const MOBILE = {
  hero:     { pos: [0.6, 4.6, 21], tgt: [0.4, 5.4, 0], fov: 50 },
  path:     { pos: [9.5, 1.6, 11], tgt: [0, 4.8, -1], fov: 46 },
  craft:    { pos: [-6.5, 4.8, 12], tgt: [0, 4.4, 0], fov: 46 },
  works:    { pos: [8.5, 3.2, 8], tgt: [9.5, 3.0, -4], fov: 50 },
  works2:   { pos: [26.0, 3.4, 8], tgt: [26.5, 3.0, -4], fov: 50 },
  thoughts: { pos: [-6, 12, 44], tgt: [6, 5, -20], fov: 54 },
  contact:  { pos: [-1.4, 6.6, 7.5], tgt: [-2.3, 6.6, 0], fov: 40 },
};

const canvas = document.getElementById("world");
const loaderEl = document.getElementById("loader");

function fail() {
  document.documentElement.classList.add("no-webgl");
  loaderEl?.classList.add("is-done");
  document.dispatchEvent(new CustomEvent("world:ready"));
}

let renderer;
try {
  renderer = new THREE.WebGLRenderer({ canvas, antialias: !coarse, powerPreference: "high-performance" });
} catch (e) {
  console.warn("WebGL unavailable, showing the poster fallback", e);
  fail();
}

if (renderer) build();

function build() {
  const dprCap = coarse ? 1.35 : 1.75;
  renderer.setPixelRatio(Math.min(devicePixelRatio, dprCap));
  renderer.setSize(innerWidth, innerHeight, false);
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;

  const scene = new THREE.Scene();
  scene.background = new THREE.Color(NIGHT);
  scene.fog = new THREE.FogExp2(NIGHT, 0.03);
  const pmrem = new THREE.PMREMGenerator(renderer);
  scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
  scene.environmentIntensity = 0.55;

  const camera = new THREE.PerspectiveCamera(38, innerWidth / innerHeight, 0.1, 400);

  // ---------- loading with real progress ----------
  const manager = new THREE.LoadingManager();
  const texLoader = new THREE.TextureLoader(manager);
  const num = document.getElementById("loaderNum");
  const bar = document.getElementById("loaderBar");
  const slowTimer = setTimeout(() => loaderEl.classList.add("is-slow"), 3500);
  manager.onProgress = (_url, loaded, total) => {
    const p = Math.round((loaded / total) * 100);
    num.textContent = String(p).padStart(3, "0");
    bar.style.transform = `scaleX(${p / 100})`;
  };
  const tex = (url, srgb = true) => {
    const t = texLoader.load(url);
    if (srgb) t.colorSpace = THREE.SRGBColorSpace;
    t.anisotropy = 4;
    return t;
  };

  // ---------- lights ----------
  const key = new THREE.DirectionalLight(0xdfe7ff, 2.4);
  key.position.set(-7, 13, 11);
  key.castShadow = true;
  key.shadow.mapSize.set(coarse ? 1024 : 2048, coarse ? 1024 : 2048);
  Object.assign(key.shadow.camera, { left: -12, right: 12, top: 12, bottom: -4, near: 1, far: 45 });
  key.shadow.bias = -0.0004;
  scene.add(key);

  const rim = new THREE.SpotLight(0x6f93ff, 90, 40, 0.5, 0.6, 1.6);
  rim.position.set(9, 10, -9);
  rim.target.position.set(0, 3.5, 0);
  scene.add(rim, rim.target);

  scene.add(new THREE.HemisphereLight(0x2a3550, 0x05070c, 0.35));

  // ---------- floor: dark polished ice ----------
  const floor = new THREE.Mesh(
    new THREE.PlaneGeometry(300, 300),
    new THREE.MeshStandardMaterial({ color: 0x0a0e16, roughness: 0.42, metalness: 0.35 })
  );
  floor.rotation.x = -Math.PI / 2;
  floor.receiveShadow = true;
  scene.add(floor);

  // ---------- brushed steel texture (procedural, horizontal grain) ----------
  const grain = (() => {
    const c = document.createElement("canvas");
    c.width = c.height = 1024;
    const g = c.getContext("2d");
    g.fillStyle = "#8a8a8a";
    g.fillRect(0, 0, 1024, 1024);
    for (let i = 0; i < 9000; i++) {
      const v = 110 + Math.random() * 60;
      g.strokeStyle = `rgba(${v},${v},${v},${0.08 + Math.random() * 0.18})`;
      g.lineWidth = Math.random() * 1.6 + 0.2;
      const y = Math.random() * 1024;
      const x = Math.random() * 1024;
      g.beginPath();
      g.moveTo(x - 300, y);
      g.lineTo(x + 300 + Math.random() * 400, y + (Math.random() - 0.5) * 2);
      g.stroke();
    }
    const t = new THREE.CanvasTexture(c);
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.repeat.set(0.35, 0.35);
    t.anisotropy = 8;
    return t;
  })();

  const steel = new THREE.MeshPhysicalMaterial({
    color: 0xcfd5de, metalness: 1, roughness: 0.34, roughnessMap: grain,
    bumpMap: grain, bumpScale: 0.25, clearcoat: 0.3, clearcoatRoughness: 0.35,
    anisotropy: 0.6, envMapIntensity: 1.2,
  });

  // ---------- the monolith: logo extruded from its 64-unit grid ----------
  const S = 0.12;
  const v2 = ([x, y]) => new THREE.Vector2((x - 32) * S, (32 - y) * S);
  const shape = (pts) => {
    const s = new THREE.Shape();
    pts.forEach((p, i) => (i ? s.lineTo(...v2(p).toArray()) : s.moveTo(...v2(p).toArray())));
    s.closePath();
    return s;
  };
  const DEPTH = 1.0;
  const ex = { depth: DEPTH, bevelEnabled: true, bevelThickness: 0.06, bevelSize: 0.05, bevelSegments: 4, curveSegments: 1 };
  const logo = new THREE.Group();
  logo.position.y = 32 * S + 0.02; // bottom bar rests on the ice
  for (const pts of [
    [[22, 6], [58, 6], [58, 58], [6, 58], [6, 22], [15, 22], [15, 49], [49, 49], [49, 15], [22, 15]],
    [[22, 22], [42, 22], [42, 42], [34, 42], [34, 30], [30, 30], [30, 42], [22, 42]],
  ]) {
    const geo = new THREE.ExtrudeGeometry(shape(pts), ex);
    geo.translate(0, 0, -DEPTH / 2);
    const m = new THREE.Mesh(geo, steel);
    m.castShadow = m.receiveShadow = true;
    logo.add(m);
  }

  // the blue cube: the one light source of the brand
  const cubeMat = new THREE.MeshPhysicalMaterial({
    color: 0x1d46c9, metalness: 0.4, roughness: 0.18, clearcoat: 1, clearcoatRoughness: 0.08,
    emissive: BLUE, emissiveIntensity: 1.2,
  });
  const cube = new THREE.Mesh(new THREE.BoxGeometry(9 * S, 9 * S, DEPTH), cubeMat);
  const cubeHome = v2([10.5, 10.5]);
  cube.position.set(cubeHome.x, cubeHome.y, 0);
  cube.castShadow = true;
  logo.add(cube);
  const glow = new THREE.PointLight(BLUE, 6, 18, 1.8);
  glow.position.set(cubeHome.x, cubeHome.y, 1.2);
  logo.add(glow);
  scene.add(logo);

  // service markers on the front face, one per craft item
  const markerGeo = new THREE.OctahedronGeometry(0.16, 0);
  const markers = [[40, 10.5], [53.5, 32], [32, 53.5], [10.5, 40], [32, 26], [38, 37]].map(([x, y]) => {
    const m = new THREE.Mesh(markerGeo, new THREE.MeshStandardMaterial({ color: 0x0b1020, emissive: BLUE, emissiveIntensity: 0.0 }));
    const p = v2([x, y]);
    m.position.set(p.x, p.y, DEPTH / 2 + 0.22);
    logo.add(m);
    return m;
  });

  // ---------- portrait emerging from the night behind the monolith ----------
  const fade = (() => {
    const c = document.createElement("canvas");
    c.width = c.height = 512;
    const g = c.getContext("2d");
    const r = g.createRadialGradient(256, 220, 60, 256, 256, 256);
    r.addColorStop(0, "#fff");
    r.addColorStop(0.55, "#bbb");
    r.addColorStop(1, "#000");
    g.fillStyle = r;
    g.fillRect(0, 0, 512, 512);
    return new THREE.CanvasTexture(c);
  })();
  const portraitMat = new THREE.MeshBasicMaterial({
    map: tex("../img/portrait-hero.webp"), alphaMap: fade, transparent: true, depthWrite: false, toneMapped: false, fog: false, opacity: 1,
  });
  const portrait = new THREE.Mesh(new THREE.PlaneGeometry(11, 11), portraitMat);
  portrait.position.set(7.8, 6.2, -11);
  scene.add(portrait);

  // ---------- gallery wall for the works chapters ----------
  const workFiles = ["piligrim", "mirkazoku", "okraina", "letnijfrukt", "krabstar", "moremont"];
  const panes = workFiles.map((name, i) => {
    const g = new THREE.Group();
    const frame = new THREE.Mesh(new THREE.BoxGeometry(4.3, 2.8, 0.12), steel);
    frame.castShadow = true;
    const screen = new THREE.Mesh(
      new THREE.PlaneGeometry(4.1, 2.56),
      new THREE.MeshBasicMaterial({ map: tex(`../img/work-${name}.webp`), toneMapped: false, color: 0xbfc6d4 })
    );
    screen.position.z = 0.065;
    screen.userData.work = i;
    g.add(frame, screen);
    g.position.set(9 + i * 3.7, 2.7 + (i % 2) * 0.55, -4 - (i % 3) * 0.5);
    g.rotation.y = (i % 2 ? -1 : 1) * 0.08;
    g.userData = { screen, base: g.position.clone(), hover: 0 };
    scene.add(g);
    return g;
  });
  const screens = panes.map((p) => p.userData.screen);

  // ---------- atmosphere: stars, aurora, snow ----------
  const stars = (() => {
    const n = 1400;
    const a = new Float32Array(n * 3);
    for (let i = 0; i < n; i++) {
      const th = Math.random() * Math.PI * 2;
      const ph = Math.random() * Math.PI * 0.45;
      const r = 180;
      a.set([r * Math.sin(ph) * Math.cos(th), r * Math.cos(ph) * 0.8 + 10, r * Math.sin(ph) * Math.sin(th) - 40], i * 3);
    }
    const geo = new THREE.BufferGeometry();
    geo.setAttribute("position", new THREE.BufferAttribute(a, 3));
    return new THREE.Points(geo, new THREE.PointsMaterial({ color: 0xaab8d8, size: 0.6, sizeAttenuation: true, fog: false, transparent: true, opacity: 0.7 }));
  })();
  scene.add(stars);

  const auroraMat = new THREE.ShaderMaterial({
    transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, fog: false,
    uniforms: { uTime: { value: 0 }, uAmp: { value: 0.4 } },
    vertexShader: "varying vec2 vUv; void main(){ vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.); }",
    fragmentShader: `
      varying vec2 vUv; uniform float uTime; uniform float uAmp;
      float h(vec2 p){ return fract(sin(dot(p, vec2(127.1,311.7))) * 43758.5453); }
      float n(vec2 p){ vec2 i=floor(p), f=fract(p); f=f*f*(3.-2.*f);
        return mix(mix(h(i),h(i+vec2(1,0)),f.x), mix(h(i+vec2(0,1)),h(i+vec2(1,1)),f.x), f.y); }
      void main(){
        float x = vUv.x * 6.0;
        float wave = n(vec2(x * .55 + uTime * .03, uTime * .02)) * .5 + n(vec2(x * 1.3 - uTime * .05, 3.)) * .25;
        float band = smoothstep(.0, .35, vUv.y - wave * .35) * smoothstep(.95, .45, vUv.y - wave * .25);
        float rays = .55 + .45 * n(vec2(x * 7. + uTime * .08, vUv.y * .4));
        vec3 col = mix(vec3(.10,.28,1.0), vec3(.25,.75,1.0), vUv.y);
        float edge = smoothstep(0., .25, vUv.x) * smoothstep(1., .75, vUv.x);
        gl_FragColor = vec4(col * band * rays * edge * uAmp * .55, 1.);
      }`,
  });
  const aurora = new THREE.Mesh(new THREE.PlaneGeometry(220, 60), auroraMat);
  aurora.position.set(10, 34, -95);
  scene.add(aurora);

  const snow = (() => {
    const n = coarse ? 900 : 2200;
    const a = new Float32Array(n * 3);
    for (let i = 0; i < n; i++) a.set([Math.random() * 80 - 30, Math.random() * 22, Math.random() * 60 - 35], i * 3);
    const geo = new THREE.BufferGeometry();
    geo.setAttribute("position", new THREE.BufferAttribute(a, 3));
    const dot = (() => {
      const c = document.createElement("canvas");
      c.width = c.height = 32;
      const g = c.getContext("2d");
      const r = g.createRadialGradient(16, 16, 0, 16, 16, 16);
      r.addColorStop(0, "rgba(255,255,255,1)");
      r.addColorStop(1, "rgba(255,255,255,0)");
      g.fillStyle = r;
      g.fillRect(0, 0, 32, 32);
      return new THREE.CanvasTexture(c);
    })();
    return new THREE.Points(geo, new THREE.PointsMaterial({ size: 0.07, map: dot, color: 0xdfe6f5, transparent: true, opacity: 0.75, depthWrite: false }));
  })();
  scene.add(snow);

  // ---------- post: bloom only catches the cube, markers and highlights ----------
  const composer = new EffectComposer(renderer);
  composer.addPass(new RenderPass(scene, camera));
  const bloom = new UnrealBloomPass(new THREE.Vector2(innerWidth, innerHeight), 0.55, 0.65, 0.82);
  composer.addPass(bloom);
  composer.addPass(new OutputPass());

  // ---------- camera rig driven by the conductor ----------
  const lerp = (a, b, t) => a + (b - a) * t;
  const ease = (t) => t * t * (3 - 2 * t);
  const isPortrait = () => innerWidth / innerHeight < 0.85;
  const camOf = (c) => (isPortrait() && MOBILE[c.id] ? { ...c, ...MOBILE[c.id] } : c);
  const vA = new THREE.Vector3(), vB = new THREE.Vector3(), tA = new THREE.Vector3(), tB = new THREE.Vector3();
  const look = new THREE.Vector3();
  const pointer = { x: 0, y: 0, sx: 0, sy: 0 };
  let svcActive = 0;
  let progress = 0;

  function applyState(p) {
    const i = Math.min(CHAPTERS.length - 1, Math.floor(p));
    const j = Math.min(CHAPTERS.length - 1, i + 1);
    const t = ease(p - i);
    const a = camOf(CHAPTERS[i]);
    const b = camOf(CHAPTERS[j]);
    vA.fromArray(a.pos); vB.fromArray(b.pos);
    tA.fromArray(a.tgt); tB.fromArray(b.tgt);
    camera.position.lerpVectors(vA, vB, t);
    look.lerpVectors(tA, tB, t);
    camera.fov = lerp(a.fov, b.fov, t);
    scene.fog.density = lerp(a.fog, b.fog, t);
    key.intensity = lerp(a.key, b.key, t);
    cubeMat.emissiveIntensity = lerp(a.cube, b.cube, t);
    glow.intensity = lerp(a.glow, b.glow, t);
    auroraMat.uniforms.uAmp.value = lerp(a.aurora, b.aurora, t);
    portraitMat.opacity = lerp(a.portrait, b.portrait, t);
    portrait.visible = portraitMat.opacity > 0.01;
    // service markers only live in the craft chapter
    const craftWeight = Math.max(0, 1 - Math.abs(p - 2) * 1.6);
    markers.forEach((m, k) => {
      const target = craftWeight * (k === svcActive ? 3.2 : 0.55);
      m.material.emissiveIntensity = lerp(m.material.emissiveIntensity, target, 0.12);
      m.visible = craftWeight > 0.01;
    });
  }

  const conductor = window.createScrollConductor({
    sections: document.querySelectorAll("[data-cam]"),
    damping: 4.2,
    reducedMotion: reduced,
    onUpdate: (s) => { progress = s.smooth; },
    onChapterChange: (index) => document.dispatchEvent(new CustomEvent("world:chapter", { detail: index })),
  });

  document.addEventListener("world:svc", (e) => { svcActive = e.detail; });
  let domHoverWork = -1;
  document.addEventListener("world:work", (e) => { domHoverWork = e.detail; });

  // ---------- interaction: hover / click the gallery panes ----------
  const ray = new THREE.Raycaster();
  const ndc = new THREE.Vector2();
  let hoverWork = -1;
  addEventListener("pointermove", (e) => {
    pointer.x = (e.clientX / innerWidth) * 2 - 1;
    pointer.y = (e.clientY / innerHeight) * 2 - 1;
    ndc.set(pointer.x, -pointer.y);
  }, { passive: true });
  const worksActive = () => progress > 2.6 && progress < 4.6;
  addEventListener("click", (e) => {
    if (hoverWork < 0 || !worksActive() || e.target.closest("a, button, input, textarea, label, .panel")) return;
    const link = document.querySelector(`[data-work="${hoverWork}"]`);
    if (link) location.href = link.href;
  });

  // ---------- frame loop with a small quality governor ----------
  const clock = new THREE.Clock();
  let frames = 0, acc = 0, degraded = false, running = true;
  const snowPos = snow.geometry.attributes.position;

  function frame() {
    if (!running) return;
    const dt = Math.min(clock.getDelta(), 1 / 30);
    const time = clock.elapsedTime;

    applyState(progress);

    // restrained pointer parallax, blended out on touch and reduced motion
    const par = reduced || coarse ? 0 : 1;
    pointer.sx = lerp(pointer.sx, pointer.x * par, 0.05);
    pointer.sy = lerp(pointer.sy, pointer.y * par, 0.05);
    camera.position.x += pointer.sx * 0.35;
    camera.position.y -= pointer.sy * 0.2;
    camera.lookAt(look);
    camera.updateProjectionMatrix();

    if (!reduced) {
      logo.rotation.y = Math.sin(time * 0.18) * 0.035;
      cube.position.z = Math.sin(time * 0.9) * 0.06;
      cube.rotation.z = Math.sin(time * 0.4) * 0.02;
      auroraMat.uniforms.uTime.value = time;
      for (let i = 0; i < snowPos.count; i++) {
        let y = snowPos.getY(i) - dt * (0.35 + (i % 7) * 0.05);
        if (y < 0) y += 22;
        snowPos.setY(i, y);
        snowPos.setX(i, snowPos.getX(i) + Math.sin(time * 0.5 + i) * dt * 0.06);
      }
      snowPos.needsUpdate = true;
    }

    // pane hover from the 3D raycast or from the DOM list
    hoverWork = -1;
    if (worksActive() && !coarse) {
      ray.setFromCamera(ndc, camera);
      const hit = ray.intersectObjects(screens, false)[0];
      if (hit) hoverWork = hit.object.userData.work;
    }
    const lit = hoverWork >= 0 ? hoverWork : domHoverWork;
    canvas.style.cursor = hoverWork >= 0 ? "pointer" : "";
    document.body.classList.toggle("is-pane-hover", hoverWork >= 0);
    panes.forEach((g, k) => {
      const u = g.userData;
      u.hover = lerp(u.hover, k === lit ? 1 : 0, 0.1);
      g.position.z = u.base.z + u.hover * 0.7;
      g.scale.setScalar(1 + u.hover * 0.05);
      u.screen.material.color.setScalar(0.75 + u.hover * 0.25);
    });

    composer.render();

    // governor: drop DPR and bloom if the device cannot hold ~40 fps
    frames++; acc += dt;
    if (!degraded && acc > 2.5) {
      if (frames / acc < 40) {
        degraded = true;
        renderer.setPixelRatio(1);
        bloom.enabled = false;
        composer.setSize(innerWidth, innerHeight);
      }
      frames = 0; acc = 0;
    }
    requestAnimationFrame(frame);
  }

  function resize() {
    camera.aspect = innerWidth / innerHeight;
    renderer.setSize(innerWidth, innerHeight, false);
    composer.setSize(innerWidth, innerHeight);
  }
  addEventListener("resize", resize);
  document.addEventListener("visibilitychange", () => {
    running = !document.hidden;
    if (running) { clock.getDelta(); requestAnimationFrame(frame); }
  });
  canvas.addEventListener("webglcontextlost", (e) => { e.preventDefault(); fail(); });

  manager.onLoad = async () => {
    clearTimeout(slowTimer);
    await document.fonts.ready;
    conductor.start();
    progress = conductor.getState().exact;
    applyState(progress);
    camera.lookAt(look);
    renderer.compile(scene, camera);
    requestAnimationFrame(frame);
    setTimeout(() => {
      loaderEl.classList.add("is-done");
      document.documentElement.classList.add("is-ready");
      document.dispatchEvent(new CustomEvent("world:ready"));
    }, 250);
  };
  manager.onError = (url) => console.warn("Asset failed:", url);
}
