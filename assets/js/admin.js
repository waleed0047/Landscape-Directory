(function () {
'use strict';
var $ = function (s, c) { return (c || document).querySelector(s); };
var $$ = function (s, c) { return [].slice.call((c || document).querySelectorAll(s)); };

/* image upload fields */
document.addEventListener('change', function (e) {
  var f = e.target; if (!f.matches || !f.matches('input[type=file][data-up]')) return;
  var file = f.files[0]; if (!file) return;
  var fd = new FormData(); fd.append('file', file); fd.append('folder', f.dataset.up); fd.append('_csrf', ADMIN.csrf);
  var row = f.closest('.imgrow'), txt = $('input[type=text]', row), prev = $('.prev', row), hint = $('small', row); hint.textContent = 'Uploading…';
  fetch(ADMIN.up, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
    if (j.ok) { txt.value = j.path; prev.src = j.url; hint.textContent = 'Uploaded.'; } else hint.textContent = j.msg || 'Upload failed.'; f.value = '';
  }).catch(function () { hint.textContent = 'Upload failed.'; });
});
$$('.imgrow input[type=text]').forEach(function (t) { t.addEventListener('change', function () { var p = $('.prev', t.closest('.imgrow')); if (t.value) p.src = /^https?:/.test(t.value) ? t.value : (document.baseURI.replace(/admin\/.*$/, '') + t.value); }); });

/* rich text editor */
$$('.rte-wrap').forEach(function (w) {
  var ed = $('.rte', w), ta = $('textarea', w), form = w.closest('form');
  w.addEventListener('mousedown', function (e) { if (e.target.closest('.rte-bar button')) e.preventDefault(); });
  $('.rte-bar', w).addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return; var c = b.dataset.c; ed.focus();
    if (c === 'link') { var u = prompt('Link URL (https://…)'); if (u && /^(https?:|mailto:|\/|#)/i.test(u)) document.execCommand('createLink', false, u); }
    else if (c === 'image') { var fi = document.createElement('input'); fi.type = 'file'; fi.accept = 'image/jpeg,image/png,image/webp,image/gif'; fi.onchange = function () { var f = fi.files[0]; if (!f) return; var fd = new FormData(); fd.append('file', f); fd.append('folder', 'blogs'); fd.append('_csrf', ADMIN.csrf); b.disabled = true; fetch(ADMIN.up, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { b.disabled = false; if (j.ok) { ed.focus(); document.execCommand('insertImage', false, j.url); form.dispatchEvent(new Event('input')); } else alert(j.msg || 'Upload failed.'); }).catch(function () { b.disabled = false; alert('Upload failed.'); }); }; fi.click(); }
    else if (c.indexOf('formatBlock:') === 0) document.execCommand('formatBlock', false, c.split(':')[1]);
    else document.execCommand(c, false, null);
  });
  form.addEventListener('submit', function () { ta.value = ed.innerHTML; });
});

/* before/after project repeater */
var pl = $('#proj-list'), pt = $('#proj-tpl'), pc = pl ? pl.children.length + 100 : 0;
if ($('#proj-add')) $('#proj-add').addEventListener('click', function () { var h = pt.innerHTML.replace(/__i__/g, pc++); var d = document.createElement('div'); d.innerHTML = h; pl.appendChild(d.firstElementChild); });
document.addEventListener('click', function (e) { if (e.target.classList.contains('proj-del')) e.target.closest('.proj-row').remove(); });

/* geocoding via OpenStreetMap Nominatim (runs in the admin's browser) */
function geocode(q) {
  return fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=us&q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); });
}
var g1 = $('#geo-one');
if (g1) g1.addEventListener('click', function () {
  var f = $('#bizform'), v = function (n) { return f.elements[n].value.trim(); };
  var q = [v('address'), v('city'), v('state'), v('zip')].filter(Boolean).join(', '), msg = $('#geo-msg');
  if (!v('address')) { msg.textContent = 'Enter a street address first.'; return; }
  msg.textContent = 'Searching…';
  geocode(q).then(function (r) { if (!r.length) { msg.textContent = 'No match found. Enter coordinates manually.'; return; } f.elements.lat.value = (+r[0].lat).toFixed(6); f.elements.lng.value = (+r[0].lon).toFixed(6); f.elements.coord_source.value = 'OpenStreetMap Nominatim geocode of listed address'; msg.innerHTML = 'Found: ' + r[0].display_name.replace(/</g, '&lt;') + ' – check it, then save.'; }).catch(function (e) { msg.textContent = 'Lookup failed (' + e.message + ').'; });
});
var run = $('#geo-run');
if (run) run.addEventListener('click', function () {
  var rows = $$('#geo-table tr[data-id]').filter(function (r) { return r.dataset.q; }), i = 0, st = $('#geo-status'), ap = $('#geo-apply');
  if (!rows.length) { st.textContent = 'Nothing to look up.'; return; }
  run.disabled = true;
  (function next() {
    if (i >= rows.length) { st.textContent = 'Done. Tick the correct results and apply.'; ap.disabled = false; run.disabled = false; return; }
    var r = rows[i++]; st.textContent = 'Looking up ' + i + ' of ' + rows.length + '…';
    geocode(r.dataset.q).then(function (j) {
      if (j.length) { var id = r.dataset.id; $('.res', r).textContent = (+j[0].lat).toFixed(5) + ', ' + (+j[0].lon).toFixed(5) + ' – ' + j[0].display_name; $('.acc', r).innerHTML = '<input type="checkbox" name="geo[' + id + '][ok]" value="1"><input type="hidden" name="geo[' + id + '][lat]" value="' + j[0].lat + '"><input type="hidden" name="geo[' + id + '][lng]" value="' + j[0].lon + '">'; }
      else $('.res', r).textContent = 'No match';
    }).catch(function () { $('.res', r).textContent = 'Lookup failed'; }).then(function () { setTimeout(next, 1200); });
  })();
});

/* menu editor: add / move / remove links */
document.addEventListener('click', function (e) {
  var t = e.target;
  if (t.matches('[data-addnav]')) { var box = t.closest('.navbox'), d = document.createElement('div'); d.innerHTML = $('template', box).innerHTML.trim(); $('.navrows', box).appendChild(d.firstElementChild); t.closest('form').dispatchEvent(new Event('input')); }
  else if (t.matches('.navrow [data-rm]')) { var f = t.closest('form'); t.closest('.navrow').remove(); f.dispatchEvent(new Event('input')); }
  else if (t.matches('.navrow [data-mv]')) { var r = t.closest('.navrow'), dir = +t.dataset.mv; if (dir < 0 && r.previousElementSibling) r.parentNode.insertBefore(r, r.previousElementSibling); if (dir > 0 && r.nextElementSibling) r.parentNode.insertBefore(r.nextElementSibling, r); t.closest('form').dispatchEvent(new Event('input')); }
});

/* warn before leaving with unsaved changes */
var dirty = false;
$$('form.form-admin').forEach(function (f) {
  ['input', 'change'].forEach(function (ev) { f.addEventListener(ev, function () { dirty = true; f.classList.add('dirty'); }); });
  f.addEventListener('submit', function () { dirty = false; });
});
window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

/* keep the login alive while this tab is open; warn if it has expired */
setInterval(function () {
  fetch(ADMIN.ping, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) {
    if (r.status !== 204 && !$('#sess-warn')) { var d = document.createElement('div'); d.id = 'sess-warn'; d.className = 'notice err'; d.style.cssText = 'position:fixed;top:10px;left:50%;transform:translateX(-50%);z-index:99'; d.innerHTML = 'Your login has expired. Copy any text you have typed, then <a href="" target="_blank">log in again in a new tab</a>.'; document.body.appendChild(d); }
  }).catch(function () {});
}, 300000);
})();
