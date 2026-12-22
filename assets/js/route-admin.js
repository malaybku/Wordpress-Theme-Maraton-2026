(function () {
  var el = document.getElementById('bmw-admin-map'); if (!el || !window.L) return;
  var map = L.map(el).setView([23.23, 87.07], 11); // Bankura area, view only; no stop is placed from this
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
  var tbody = document.querySelector('#bmw-stops tbody'), layer = L.layerGroup().addTo(map), picking = null;
  function draw() {
    layer.clearLayers(); var pts = [];
    tbody.querySelectorAll('tr').forEach(function (tr, i) {
      var la = parseFloat(tr.querySelector('.lat').value), ln = parseFloat(tr.querySelector('.lng').value);
      if (isNaN(la) || isNaN(ln)) return; pts.push([la, ln]);
      L.marker([la, ln]).bindTooltip((i + 1) + '. ' + tr.querySelector('input[name$="[name]"]').value).addTo(layer);
    });
    if (pts.length) map.fitBounds(pts, { padding: [30, 30], maxZoom: 15 });
  }
  tbody.addEventListener('input', draw); draw();
  tbody.addEventListener('click', function (e) {
    if (!e.target.classList.contains('pick')) return;
    picking = e.target.closest('tr'); el.style.cursor = 'crosshair';
    document.getElementById('bmw-road-msg').textContent = 'Click the location on the map.';
  });
  map.on('click', function (e) {
    if (!picking) return;
    picking.querySelector('.lat').value = e.latlng.lat.toFixed(6); picking.querySelector('.lng').value = e.latlng.lng.toFixed(6);
    picking = null; el.style.cursor = ''; document.getElementById('bmw-road-msg').textContent = 'Coordinates set. Remember to save.'; draw();
  });
  document.getElementById('bmw-add-stop').addEventListener('click', function () {
    var i = tbody.querySelectorAll('tr').length, n = 'stop[' + i + ']', tr = document.createElement('tr');
    tr.innerHTML = '<td><input type="hidden" name="' + n + '[id]" value="0"><input type="number" step="0.1" class="form-control form-control-sm" name="' + n + '[seq]" value="' + (i + 1) + '"></td>' +
      '<td><input class="form-control form-control-sm" name="' + n + '[name]"></td><td><input class="form-control form-control-sm" name="' + n + '[desc]"></td><td><input class="form-control form-control-sm lat" size="11" name="' + n + '[lat]"></td><td><input class="form-control form-control-sm lng" size="11" name="' + n + '[lng]"></td>' +
      '<td><select class="form-select form-select-sm" name="' + n + '[type]"><option value="start">Start</option><option value="via" selected>Via</option><option value="finish">Finish</option></select></td>' +
      '<td><input type="checkbox" class="form-check-input" name="' + n + '[verified]" value="1"></td><td><button type="button" class="btn btn-sm btn-outline-secondary pick">Pick on map</button> <label><input type="checkbox" class="form-check-input" name="' + n + '[remove]" value="1"> Remove</label></td>';
    tbody.appendChild(tr);
  });
  document.getElementById('bmw-fetch-road').addEventListener('click', function () {
    var msg = document.getElementById('bmw-road-msg'), stops = JSON.parse(document.getElementById('bmw-stops-json').textContent);
    if (stops.length < 2 || stops.some(function (s) { return s.lat === null || s.lng === null; })) { msg.textContent = 'Save coordinates for every stop first.'; return; }
    msg.textContent = 'Requesting road route...';
    var path = stops.map(function (s) { return s.lng + ',' + s.lat; }).join(';');
    fetch('https://router.project-osrm.org/route/v1/driving/' + path + '?overview=full&geometries=geojson').then(function (r) { return r.json(); }).then(function (d) {
      if (d.code !== 'Ok' || !d.routes || !d.routes[0]) throw new Error(d.message || d.code);
      var rt = d.routes[0], fd = new FormData();
      fd.append('action', 'bmw_save_geometry'); fd.append('nonce', BMW_ADMIN_ROUTE.nonce);
      fd.append('coords', JSON.stringify(rt.geometry.coordinates)); fd.append('distance', rt.distance);
      return fetch(BMW_ADMIN_ROUTE.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
    }).then(function (j) { msg.textContent = j.success ? 'Saved. Road distance: ' + j.data.km + ' km. Reload to see the status.' : 'Could not save: ' + j.data; })
      .catch(function (err) { msg.textContent = 'Routing failed: ' + err.message; });
  });
})();
