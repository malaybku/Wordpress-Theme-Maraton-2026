(function () {
  var grid = document.getElementById('bmw-grid'); if (!grid) return;
  var links = [].slice.call(grid.querySelectorAll('a'));
  document.querySelectorAll('.g-filter button').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('.g-filter button').forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
      links.forEach(function (a) { a.hidden = b.dataset.cat && a.dataset.cat !== b.dataset.cat; });
    });
  });
  var box = document.createElement('div'); box.className = 'lb'; box.hidden = true; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true'); box.setAttribute('aria-label', 'Image viewer');
  box.innerHTML = '<button class="lb-x" aria-label="Close">&times;</button><button class="lb-p" aria-label="Previous">&#8249;</button><figure><img alt=""><figcaption></figcaption></figure><button class="lb-n" aria-label="Next">&#8250;</button>';
  document.body.appendChild(box);
  var img = box.querySelector('img'), cap = box.querySelector('figcaption'), cur = 0, last = null;
  function vis() { return links.filter(function (a) { return !a.hidden; }); }
  function show(i) { var v = vis(); if (!v.length) return; cur = (i + v.length) % v.length; img.src = v[cur].href; img.alt = v[cur].dataset.alt || ''; cap.textContent = v[cur].dataset.cap || ''; }
  function open(a) { last = a; box.hidden = false; show(vis().indexOf(a)); box.querySelector('.lb-x').focus(); }
  function close() { box.hidden = true; img.src = ''; if (last) last.focus(); }
  grid.addEventListener('click', function (e) { var a = e.target.closest('a'); if (a) { e.preventDefault(); open(a); } });
  box.querySelector('.lb-x').onclick = close; box.querySelector('.lb-p').onclick = function () { show(cur - 1); }; box.querySelector('.lb-n').onclick = function () { show(cur + 1); };
  box.addEventListener('click', function (e) { if (e.target === box) close(); });
  document.addEventListener('keydown', function (e) { if (box.hidden) return; if (e.key === 'Escape') close(); if (e.key === 'ArrowLeft') show(cur - 1); if (e.key === 'ArrowRight') show(cur + 1); });
})();
