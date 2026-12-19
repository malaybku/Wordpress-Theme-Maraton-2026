(function () {
  var D = window.BMW_ROUTE, box = document.getElementById('bmw-map');
  var items = [].slice.call(document.querySelectorAll('.htl li')), htl = document.getElementById('bmw-htl'), htlWrap = document.querySelector('.htl-wrap'), lastPassed = -1;
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!D || !box || !window.L) return;
  if (!D.ready) { box.outerHTML = '<p class="note">The map will appear once verified coordinates have been entered for every stop.</p>'; return; }

  var map = L.map(box, { scrollWheelZoom: false });
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
  var stopPts = D.stops.map(function (s) { return [s.lat, s.lng]; });
  var path = D.geometry || stopPts; // without stored road geometry the line is only a straight-line preview
  map.fitBounds(L.latLngBounds(path), { padding: [30, 30] });

  D.stops.forEach(function (s, i) {
    var cls = s.type === 'start' ? 'm-start' : s.type === 'finish' ? 'm-finish' : 'm-via';
    var ic = L.divIcon({ className: '', html: '<span class="mk ' + cls + '">' + (s.type === 'start' ? 'S' : s.type === 'finish' ? 'F' : i + 1) + '</span>', iconSize: [28, 28], iconAnchor: [14, 14] });
    L.marker([s.lat, s.lng], { icon: ic, title: s.name }).addTo(map).bindTooltip(s.name);
  });

  var line = L.polyline([], { color: '#182EAB', weight: 5, opacity: .9 }).addTo(map);
  L.polyline(path, { color: '#182EAB', weight: 3, opacity: .25, dashArray: D.geometry ? null : '6 8' }).addTo(map);
  var runner = L.marker(path[0], { icon: L.divIcon({ className: '', html: '<span class="runner" aria-hidden="true">🏃</span>', iconSize: [30, 30], iconAnchor: [15, 15] }), interactive: false, zIndexOffset: 1000 }).addTo(map);

  // Direction arrows every ~1/8 of the route
  function bearing(a, b) { var r = Math.PI / 180, y = Math.sin((b[1] - a[1]) * r) * Math.cos(b[0] * r), x = Math.cos(a[0] * r) * Math.sin(b[0] * r) - Math.sin(a[0] * r) * Math.cos(b[0] * r) * Math.cos((b[1] - a[1]) * r); return Math.atan2(y, x) / r; }
  var step = Math.max(2, Math.floor(path.length / 8));
  for (var k = step; k < path.length - 1; k += step) L.marker(path[k], { interactive: false, icon: L.divIcon({ className: '', html: '<span class="arrow" style="transform:rotate(' + (bearing(path[k], path[k + 1]) - 90) + 'deg)">➤</span>', iconSize: [18, 18], iconAnchor: [9, 9] }) }).addTo(map);

  // Index along the path where each stop is passed (nearest vertex at or after the previous one)
  var passAt = [], from = 0;
  stopPts.forEach(function (p, i) {
    var best = from, bd = Infinity;
    for (var j = from; j < path.length; j++) { var d = Math.pow(path[j][0] - p[0], 2) + Math.pow(path[j][1] - p[1], 2); if (d < bd) { bd = d; best = j; } }
    passAt.push(i === stopPts.length - 1 ? path.length - 1 : best); from = best;
  });

  var bar = document.getElementById('bmw-progress'), btn = document.getElementById('bmw-play'), raf = null;
  function render(idx) {
    line.setLatLngs(path.slice(0, idx + 1)); runner.setLatLng(path[idx]);
    if (bar) bar.style.width = (idx / (path.length - 1) * 100) + '%';
    var passed = -1;
    items.forEach(function (li, i) { var on = i < passAt.length && idx >= passAt[i]; li.classList.toggle('passed', on); if (on) passed = i; });
    if (htl) htl.style.setProperty('--p', passed < 0 ? 0 : (passed === items.length - 1 ? 1 : (items[passed].offsetLeft + items[passed].offsetWidth / 2) / htl.scrollWidth));
    if (htlWrap && passed !== lastPassed && passed >= 0) { lastPassed = passed; var li = items[passed]; htlWrap.scrollTo({ left: li.offsetLeft - htlWrap.clientWidth / 2 + li.offsetWidth / 2, behavior: reduce ? 'auto' : 'smooth' }); }
  }
  function play() {
    cancelAnimationFrame(raf);
    if (reduce) { render(path.length - 1); return; }
    var t0 = null, dur = 14000;
    (function frame(t) { if (!t0) t0 = t; var f = Math.min(1, (t - t0) / dur); render(Math.round(f * (path.length - 1))); if (f < 1) raf = requestAnimationFrame(frame); })(performance.now());
  }
  if (btn) btn.addEventListener('click', play);
  var started = false;
  if ('IntersectionObserver' in window) new IntersectionObserver(function (es, o) { if (es[0].isIntersecting && !started) { started = true; play(); o.disconnect(); } }, { threshold: .4 }).observe(box);
  else play();

  var fs = document.getElementById('bmw-full'), wrap = document.getElementById('bmw-map-wrap');
  if (fs && wrap) {
    fs.addEventListener('click', function () { if (document.fullscreenElement) document.exitFullscreen(); else if (wrap.requestFullscreen) wrap.requestFullscreen(); });
    document.addEventListener('fullscreenchange', function () { setTimeout(function () { map.invalidateSize(); }, 150); });
  }
  map.on('focus', function () { map.scrollWheelZoom.enable(); }); map.on('blur', function () { map.scrollWheelZoom.disable(); });
})();
