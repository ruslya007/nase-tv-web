(function () {
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var chapters = Array.prototype.slice.call(document.querySelectorAll('.chapter'));
  var device = document.getElementById('device');
  var beam = document.querySelector('.beam');
  var current = -1;

  function show(i) {
    if (i === current) return;
    current = i;
    chapters.forEach(function (c, k) { c.classList.toggle('is-active', k === i); });
    var aim = parseFloat(chapters[i].getAttribute('data-aim') || 0);
    device.style.transition = reduce ? 'none' : 'transform .6s cubic-bezier(.22,1,.36,1)';
    device.style.transform = 'rotate(' + aim + 'deg)';
    // paprsek zhasne u posledního kapitoly (krátké mrknutí)
    var last = i === chapters.length - 1;
    beam.style.opacity = last ? '0.25' : '1';
  }

  function onScroll() {
    var max = document.documentElement.scrollHeight - window.innerHeight;
    var p = max > 0 ? window.scrollY / max : 0;
    var i = Math.min(chapters.length - 1, Math.floor(p * chapters.length));
    show(i);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);
  onScroll(); show(Math.max(0, current));

  // odkazy v navigaci: přeskoč na odpovídající kapitolu
  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var id = a.getAttribute('href').slice(1);
      var idx = chapters.findIndex(function (c) { return c.id === id; });
      if (idx < 0) return;
      e.preventDefault();
      var max = document.documentElement.scrollHeight - window.innerHeight;
      window.scrollTo({ top: (idx + 0.5) / chapters.length * max, behavior: reduce ? 'auto' : 'smooth' });
    });
  });

  // zapnutí paprsku: dvě krátká mrknutí
  if (!reduce) {
    beam.style.opacity = 0;
    [0, 120, 180, 300, 360].forEach(function (t, k) {
      setTimeout(function () { beam.style.opacity = k % 2 ? 0.35 : 1; }, t + 200);
    });
    setTimeout(function () { beam.style.opacity = 1; }, 700);
  }

  // prachové částice
  var cv = document.getElementById('motes');
  var ctx = cv.getContext('2d');
  var dpr = Math.min(window.devicePixelRatio || 1, 1.5);
  var motes = [];
  var running = !reduce;
  function size() {
    cv.width = innerWidth * dpr; cv.height = innerHeight * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    var n = innerWidth < 768 ? 16 : 40;
    motes = [];
    for (var i = 0; i < n; i++) motes.push({ x: Math.random(), y: Math.random(), r: 1 + Math.random() * 1.5, s: Math.random() * 1000 });
  }
  size(); window.addEventListener('resize', size);
  var last = performance.now();
  function inBeam(x, y) {
    var top = 0.06, ybot = 1 - 0.11, t = Math.max(0, Math.min(1, (ybot - y) / (ybot - top)));
    var half = 0.03 + 0.47 * t; // polovina šířky kužele v poměru k šířce paprsku
    var w = innerWidth < 768 ? 0.9 : 0.7;
    return Math.abs(x - 0.5) < half * w && y > top && y < ybot;
  }
  function frame(now) {
    if (!running) return;
    var dt = Math.min(0.05, (now - last) / 1000); last = now;
    ctx.clearRect(0, 0, innerWidth, innerHeight);
    for (var i = 0; i < motes.length; i++) {
      var m = motes[i];
      m.s += dt * 0.4;
      m.x += Math.sin(m.s) * 0.0004; m.y += Math.cos(m.s * 0.8) * 0.0003 - dt * 0.004;
      if (m.y < 0) m.y = 1; if (m.x < 0) m.x = 1; if (m.x > 1) m.x = 0;
      var lit = inBeam(m.x, m.y);
      ctx.fillStyle = lit ? 'rgba(255,230,190,.8)' : 'rgba(255,230,190,.12)';
      ctx.beginPath(); ctx.arc(m.x * innerWidth, m.y * innerHeight, m.r, 0, 6.283); ctx.fill();
    }
    requestAnimationFrame(frame);
  }
  if (running) requestAnimationFrame(frame);
  document.addEventListener('visibilitychange', function () {
    if (reduce) return;
    running = !document.hidden;
    if (running) { last = performance.now(); requestAnimationFrame(frame); }
  });

  // tlačítko v kanálu Kultura
  var play = document.getElementById('play');
  if (play) play.addEventListener('click', function () {
    var on = play.getAttribute('aria-pressed') !== 'true';
    play.setAttribute('aria-pressed', on);
    play.textContent = on ? 'Zhasnout' : 'Spustit ukázku světla';
    beam.style.opacity = on ? '1' : '0.25';
    beam.style.filter = on ? 'brightness(1.6)' : 'none';
  });
})();
