(function () {
  var h = document.getElementById('siteHeader');
  var onScroll = function () { h.classList.toggle('solid', window.scrollY > 40); };
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  var t = document.querySelector('.nav-toggle'), n = document.getElementById('primaryNav');
  if (t) t.addEventListener('click', function () { var o = n.classList.toggle('open'); t.setAttribute('aria-expanded', o); });
  if (window.BMW && BMW.eventDate && document.getElementById('cd-d')) {
    var target = new Date(BMW.eventDate).getTime();
    var tick = function () {
      var s = Math.max(0, Math.floor((target - Date.now()) / 1000));
      document.getElementById('cd-d').textContent = Math.floor(s / 86400);
      document.getElementById('cd-h').textContent = Math.floor(s % 86400 / 3600);
      document.getElementById('cd-m').textContent = Math.floor(s % 3600 / 60);
      document.getElementById('cd-s').textContent = s % 60;
    };
    tick(); setInterval(tick, 1000);
  }
  // close mobile menu on link click; highlight the section in view
  document.querySelectorAll('#primaryNav a').forEach(function (a) { a.addEventListener('click', function () { n.classList.remove('open'); if (t) t.setAttribute('aria-expanded', 'false'); }); });
  var links = {}; document.querySelectorAll('#primaryNav a[data-s]').forEach(function (a) { links[a.dataset.s] = a; });
  if ('IntersectionObserver' in window && Object.keys(links).length) {
    var so = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting && links[e.target.id]) { Object.keys(links).forEach(function (k) { links[k].classList.toggle('active', k === e.target.id); }); } }); }, { rootMargin: '-40% 0px -55% 0px' });
    Object.keys(links).forEach(function (k) { var el = document.getElementById(k); if (el) so.observe(el); });
  }
  // hero video pause/play; stays paused for visitors who prefer reduced motion
  var hv = document.querySelector('.hero-video'), ht = document.getElementById('heroToggle');
  if (hv && ht) {
    var sync = function () { var p = hv.paused; ht.textContent = p ? 'Play video' : 'Pause video'; ht.setAttribute('aria-label', p ? 'Play background video' : 'Pause background video'); };
    if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) { hv.pause(); hv.removeAttribute('autoplay'); }
    ht.addEventListener('click', function () { if (hv.paused) hv.play(); else hv.pause(); sync(); });
    hv.addEventListener('play', sync); hv.addEventListener('pause', sync); sync();
  }
  // route timeline: arrows and mouse drag (scrollbar is hidden)
  var tw = document.querySelector('.htl-wrap');
  if (tw) {
    document.querySelector('.htl-prev').addEventListener('click', function () { tw.scrollBy({ left: -340, behavior: 'smooth' }); });
    document.querySelector('.htl-next').addEventListener('click', function () { tw.scrollBy({ left: 340, behavior: 'smooth' }); });
    var down = false, sx = 0, sl = 0;
    tw.addEventListener('pointerdown', function (e) { if (e.pointerType !== 'mouse') return; down = true; sx = e.clientX; sl = tw.scrollLeft; tw.classList.add('drag'); });
    window.addEventListener('pointermove', function (e) { if (down) tw.scrollLeft = sl - (e.clientX - sx); });
    window.addEventListener('pointerup', function () { down = false; tw.classList.remove('drag'); });
  }
})();
