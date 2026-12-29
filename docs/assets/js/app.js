(function () {
'use strict';
var $ = function (s, c) { return (c || document).querySelector(s); };
var $$ = function (s, c) { return [].slice.call((c || document).querySelectorAll(s)); };
var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
var idea = new URLSearchParams(location.search).get('idea');
function withIdea(u) { return idea ? u + (u.indexOf('?') < 0 ? '?' : '&') + 'idea=' + encodeURIComponent(idea) : u; }
function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

/* sticky header + mobile nav */
var hd = $('.site-header');
function sc() { if (hd) hd.classList.toggle('scrolled', window.scrollY > 30); }
sc(); addEventListener('scroll', sc, { passive: true });
var nt = $('.nav-toggle');
if (nt) { nt.addEventListener('click', function () { var o = document.body.classList.toggle('nav-open'); nt.setAttribute('aria-expanded', o); }); $$('.nav a').forEach(function (a) { a.addEventListener('click', function () { document.body.classList.remove('nav-open'); }); }); }

/* scroll reveal */
if ('IntersectionObserver' in window && !reduce) {
  var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }); }, { threshold: .12 });
  $$('.reveal').forEach(function (el) { io.observe(el); });
} else { $$('.reveal').forEach(function (el) { el.classList.add('in'); }); }

/* animated statistics */
$$('[data-count]').forEach(function (el) {
  var end = parseInt(el.getAttribute('data-count'), 10); if (isNaN(end) || reduce || !('IntersectionObserver' in window)) return;
  var o = new IntersectionObserver(function (es) { if (!es[0].isIntersecting) return; o.disconnect(); var t0 = null; (function step(t) { t0 = t0 || t; var p = Math.min(1, (t - t0) / 1200); el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(step); })(performance.now()); });
  o.observe(el);
});

/* copy buttons */
$$('[data-copy]').forEach(function (b) { b.addEventListener('click', function () { var t = $(b.dataset.copy), o = b.textContent; t.focus(); t.select(); function ok() { b.textContent = 'Copied!'; setTimeout(function () { b.textContent = o; }, 1800); }
  if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(t.value).then(ok, function () { document.execCommand('copy'); ok(); }); else { document.execCommand('copy'); ok(); } }); });

/* before / after sliders */
$$('.ba').forEach(function (b) { var r = $('.ba-range', b); if (r) r.addEventListener('input', function () { b.style.setProperty('--pos', r.value + '%'); }); });

/* lightbox */
var lb;
function lightbox(items, i) {
  if (!lb) {
    lb = document.createElement('div'); lb.className = 'lb'; lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true'); lb.setAttribute('aria-label', 'Image viewer');
    lb.style.cssText = 'position:fixed;inset:0;background:rgba(10,20,15,.92);z-index:999;display:none;align-items:center;justify-content:center';
    lb.innerHTML = '<img alt="" style="max-width:92vw;max-height:86vh;border-radius:8px"><button data-a="x" aria-label="Close" style="position:absolute;top:14px;right:18px;font-size:2rem;color:#fff;background:none;border:0;cursor:pointer">×</button><button data-a="p" aria-label="Previous" style="position:absolute;left:14px;top:50%;font-size:2.4rem;color:#fff;background:none;border:0;cursor:pointer">‹</button><button data-a="n" aria-label="Next" style="position:absolute;right:14px;top:50%;font-size:2.4rem;color:#fff;background:none;border:0;cursor:pointer">›</button>';
    document.body.appendChild(lb);
    lb.addEventListener('click', function (e) { var a = e.target.getAttribute('data-a'); if (a === 'p') show(lb._i - 1); else if (a === 'n') show(lb._i + 1); else if (a === 'x' || e.target === lb) close(); });
    document.addEventListener('keydown', function (e) { if (lb.style.display !== 'flex') return; if (e.key === 'Escape') close(); if (e.key === 'ArrowLeft') show(lb._i - 1); if (e.key === 'ArrowRight') show(lb._i + 1); });
  }
  function show(n) { lb._i = (n + lb._items.length) % lb._items.length; var a = lb._items[lb._i]; var im = $('img', lb); im.src = a.href; im.alt = ($('img', a) || {}).alt || ''; }
  function close() { lb.style.display = 'none'; if (lb._from) lb._from.focus(); }
  lb._items = items; lb._from = items[i]; lb.style.display = 'flex'; show(i); $('[data-a=x]', lb).focus();
}
var gal = $$('[data-lightbox]');
gal.forEach(function (a, i) { a.addEventListener('click', function (e) { e.preventDefault(); lightbox(gal, i); }); });

/* single business map */
var bm = $('#bizmap');
if (bm && window.L) {
  var bl = parseFloat(bm.dataset.lat), bn = parseFloat(bm.dataset.lng);
  var m1 = L.map(bm, { scrollWheelZoom: false }).setView([bl, bn], 15);
  var cfg = $('#dirmap');
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' }).addTo(m1);
  L.marker([bl, bn], { icon: pinIcon('#173F32') }).addTo(m1).bindPopup('<b>' + esc(bm.dataset.name) + '</b>');
  setTimeout(function () { m1.invalidateSize(); }, 200);
}
function pinIcon(color) { return L.divIcon({ className: 'pin', html: '<span style="--pin:' + color + '"></span>', iconSize: [30, 38], iconAnchor: [15, 36], popupAnchor: [0, -34] }); }

/* directory map */
var root = $('#dirmap');
if (root) {
  if (!window.L) { $('#m-list').innerHTML = '<p class="map-empty">The map library could not be loaded. Please check your connection.</p>'; return; }
  var d = root.dataset, data = [], markers = {}, active = null, user = null;
  root.setAttribute('data-show', 'list');
  var map = L.map('map', { zoomControl: true, scrollWheelZoom: true }).setView([+d.lat, +d.lng], +d.zoom);
  L.tileLayer(d.tiles, { maxZoom: +d.maxzoom || 19, attribution: d.attr }).addTo(map);
  var layer = L.layerGroup().addTo(map), list = $('#m-list'), count = $('#m-count'), note = $('#m-note');
  var q = $('#m-q'), cat = $('#m-cat'), loc = $('#m-loc'), dist = $('#m-dist'), geo = $('#m-geo');

  function miles(a, b, c, e) { var R = 3958.8, r = Math.PI / 180, dLa = (c - a) * r, dLo = (e - b) * r, x = Math.sin(dLa / 2) * Math.sin(dLa / 2) + Math.cos(a * r) * Math.cos(c * r) * Math.sin(dLo / 2) * Math.sin(dLo / 2); return 2 * R * Math.asin(Math.sqrt(x)); }
  function popup(b) { return '<div class="pop">' + (b.img ? '<img src="' + esc(b.img) + '" alt="" loading="lazy">' : '') + '<b>' + esc(b.name) + '</b><small>' + esc(b.address || 'Ocala, FL') + '</small><a href="' + esc(withIdea(b.url)) + '">View Details →</a></div>'; }
  function setActive(slug, fromMarker) {
    if (active && markers[active]) markers[active]._icon && markers[active]._icon.classList.remove('on');
    active = slug; $$('.m-card', list).forEach(function (c) { c.classList.toggle('on', c.dataset.slug === slug); });
    if (slug && markers[slug] && markers[slug]._icon) markers[slug]._icon.classList.add('on');
    if (fromMarker) { var c = $('.m-card[data-slug="' + slug + '"]', list); if (c) c.scrollIntoView({ block: 'nearest', behavior: reduce ? 'auto' : 'smooth' }); }
  }
  function apply() {
    var qs = (q ? q.value : '').toLowerCase().trim(), cs = cat ? cat.value : '', ls = (loc ? loc.value : '').toLowerCase().trim(), ds = dist ? +dist.value : 0;
    var c0 = user || { lat: +d.lat, lng: +d.lng };
    var res = data.filter(function (b) {
      if (qs && b.name.toLowerCase().indexOf(qs) < 0) return false;
      if (cs && b.services.indexOf(cs) < 0) return false;
      if (ls && (b.address + ' ' + b.city + ' ' + (b.areas || []).join(' ')).toLowerCase().indexOf(ls) < 0) return false;
      if (ds) { if (b.lat == null) return false; if (miles(c0.lat, c0.lng, b.lat, b.lng) > ds) return false; }
      return true;
    });
    layer.clearLayers(); markers = {}; var pts = [];
    res.forEach(function (b) { if (b.lat == null) return; var mk = L.marker([b.lat, b.lng], { icon: pinIcon(d.marker), title: b.name, keyboard: true }).bindPopup(popup(b));
      mk.on('click', function () { setActive(b.slug, true); }); mk.addTo(layer); markers[b.slug] = mk; pts.push([b.lat, b.lng]); });
    var mapped = pts.length;
    count.textContent = res.length + ' business' + (res.length === 1 ? '' : 'es') + ' · ' + mapped + ' on map';
    if (!res.length) list.innerHTML = '<div class="map-empty"><b>No businesses match.</b><br>Try clearing a filter or widening the distance.</div>';
    else list.innerHTML = res.map(function (b) { return '<article class="m-card" data-slug="' + esc(b.slug) + '" tabindex="0" role="button" aria-label="Show ' + esc(b.name) + ' on map">' + (b.img ? '<img src="' + esc(b.img) + '" alt="" loading="lazy">' : '<span class="m-noimg" aria-hidden="true"></span>') + '<div><h4>' + esc(b.name) + '</h4><p>' + esc(b.service_names.slice(0, 2).join(', ') || b.short) + '</p><p>' + esc(b.address || 'Serving Ocala') + '</p>' + (b.lat == null ? '<p class="nopin">Not yet plotted on the map</p>' : '') + '<a href="' + esc(withIdea(b.url)) + '">View Details</a></div></article>'; }).join('');
    note.hidden = !(ds && !user ? false : false);
    if (ds) { note.hidden = false; note.textContent = 'Distance measured from ' + (user ? 'your location' : 'the map centre') + '.'; } else note.hidden = true;
    if (pts.length > 1) map.fitBounds(pts, { padding: [40, 40], maxZoom: 14 }); else if (pts.length === 1) map.setView(pts[0], 14); else map.setView([+d.lat, +d.lng], +d.zoom);
    active = null;
  }
  function focusCard(c) { var b = c && c.dataset.slug; if (!b) return; setActive(b, false); var mk = markers[b]; if (mk) { if (innerWidth <= 960) { root.setAttribute('data-show', 'map'); $$('.map-tabs button', root).forEach(function (x) { x.classList.toggle('on', x.dataset.show === 'map'); }); map.invalidateSize(); } map.flyTo(mk.getLatLng(), Math.max(map.getZoom(), 14), { animate: !reduce }); mk.openPopup(); } }
  list.addEventListener('click', function (e) { if (e.target.closest('a')) return; focusCard(e.target.closest('.m-card')); });
  list.addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && e.target.classList.contains('m-card')) { e.preventDefault(); focusCard(e.target); } });
  [q, loc].forEach(function (x) { if (x) x.addEventListener('input', apply); }); [cat, dist].forEach(function (x) { if (x) x.addEventListener('change', apply); });
  if (geo) geo.addEventListener('click', function () { if (!navigator.geolocation) { alert('Location is not available in this browser.'); return; } geo.textContent = 'Locating…'; navigator.geolocation.getCurrentPosition(function (p) { user = { lat: p.coords.latitude, lng: p.coords.longitude }; geo.textContent = 'Using your location'; if (!dist.value) dist.value = dist.options[Math.min(2, dist.options.length - 1)].value; apply(); }, function () { geo.textContent = 'Use my location'; alert('Could not get your location.'); }, { timeout: 10000 }); });
  $$('.map-tabs button', root).forEach(function (b) { b.addEventListener('click', function () { root.setAttribute('data-show', b.dataset.show); $$('.map-tabs button', root).forEach(function (x) { x.classList.toggle('on', x === b); }); setTimeout(function () { map.invalidateSize(); }, 50); }); });
  var rt; addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { map.invalidateSize(); }, 150); });
  if ('ResizeObserver' in window) new ResizeObserver(function () { map.invalidateSize(); }).observe($('#map'));
  addEventListener('load', function () { map.invalidateSize(); });
  fetch(d.api, { headers: { Accept: 'application/json' } }).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (j) { data = j; apply(); setTimeout(function () { map.invalidateSize(); }, 100); })
    .catch(function () { count.textContent = ''; list.innerHTML = '<div class="map-empty"><b>Could not load businesses.</b><br>Please refresh the page.</div>'; });
}

/* Hero Custom Service Dropdown */
var heroSelectWrap = $('#heroServiceSelect');
if (heroSelectWrap) {
  var trigger = $('.custom-select-trigger', heroSelectWrap);
  var triggerSpan = $('span', trigger);
  var dropdown = $('.custom-select-dropdown', heroSelectWrap);
  var hiddenInput = $('#hc', heroSelectWrap);
  var options = $$('.custom-option', dropdown);

  trigger.addEventListener('click', function (e) {
    e.stopPropagation();
    heroSelectWrap.classList.toggle('open');
    trigger.setAttribute('aria-expanded', heroSelectWrap.classList.contains('open'));
  });

  options.forEach(function (opt) {
    opt.addEventListener('click', function (e) {
      e.stopPropagation();
      options.forEach(function (o) {
        o.classList.remove('selected');
        o.setAttribute('aria-selected', 'false');
      });
      opt.classList.add('selected');
      opt.setAttribute('aria-selected', 'true');
      triggerSpan.textContent = opt.textContent;
      hiddenInput.value = opt.dataset.value;
      heroSelectWrap.classList.remove('open');
      trigger.setAttribute('aria-expanded', 'false');
    });
  });

  document.addEventListener('click', function (e) {
    if (!heroSelectWrap.contains(e.target)) {
      heroSelectWrap.classList.remove('open');
      trigger.setAttribute('aria-expanded', 'false');
    }
  });

  // Keyboard navigation
  trigger.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') {
      e.preventDefault();
      heroSelectWrap.classList.toggle('open');
      trigger.setAttribute('aria-expanded', heroSelectWrap.classList.contains('open'));
    }
  });
}
})();
