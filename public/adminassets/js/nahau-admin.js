/* NahauAfrica admin shell: theme, dropdowns, sidebar, search, modals (fetch + SweetAlert), charts. */
(function () {
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var store = function (k, v) { try { if (v === undefined) return localStorage.getItem(k); v === null ? localStorage.removeItem(k) : localStorage.setItem(k, v); } catch (e) {} };
  var T = function (s) { var d = (window.NH && NH.dict) || {}; return s && d[s] ? d[s] : s; };
  var sw = function (o) { ['title', 'text', 'confirmButtonText', 'cancelButtonText'].forEach(function (k) { if (o[k]) o[k] = (NH.dict && o[k].replace) ? o[k].replace(/^(Futa ")?([^"]*)(")?/, function (m, a, b, c) { return a ? T('Futa "') + b + c : T(m); }) : o[k]; }); return window.Swal ? Swal.fire(o) : Promise.resolve({ isConfirmed: confirm(o.title || '') }); };
  var NH = window.NH = window.NH || {};

  /* ---------- theme ---------- */
  $$('#themeBtn, .js-theme').forEach(function (b) { b.onclick = function () {
    var r = document.documentElement, t = r.getAttribute('data-theme');
    var dark = t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches);
    var n = dark ? 'light' : 'dark'; r.setAttribute('data-theme', n); store('nh_theme', n);
  }; });

  /* ---------- dropdowns ---------- */
  function closeDD() { $$('.dd.open').forEach(function (d) { d.classList.remove('open'); }); $('#sres').classList.remove('open'); }
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-dd]');
    if (t) { var d = $('#' + t.getAttribute('data-dd')), was = d.classList.contains('open'); closeDD(); if (!was) d.classList.add('open'); return; }
    if (!e.target.closest('.dd') && !e.target.closest('#searchBox')) closeDD();
  });

  /* ---------- search ---------- */
  var gs = $('#gs');
  gs.addEventListener('input', function () {
    var q = gs.value.trim().toLowerCase(), r = $('#sres');
    if (!q) { r.classList.remove('open'); return; }
    var hits = (NH.go || []).filter(function (g) { return g[0].toLowerCase().indexOf(q) > -1; }).slice(0, 6);
    r.innerHTML = hits.length ? hits.map(function (g) { return '<a class="srl" data-go href="' + esc(g[1]) + '">' + esc(g[0]) + '<small>' + T('Nenda') + '</small></a>'; }).join('') : '<div class="note" style="padding:10px">' + T('Hakuna kilichopatikana') + '</div>';
    r.classList.add('open');
  });
  gs.addEventListener('keydown', function (e) { if (e.key === 'Enter') { var a = $('#sres [data-go]'); if (a) location.href = a.href; } if (e.key === 'Escape') { gs.blur(); closeDD(); } });
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { e.preventDefault(); gs.focus(); }
    if (e.key === 'Escape') { if ($('#ov').classList.contains('on')) closeM(); closeDD(); }
  });

  /* ---------- sidebar ---------- */
  var side = $('#side'), noPeek = false;
  function closeSide() { side.classList.remove('open'); $('#scrim').classList.remove('on'); }
  $('#nav').addEventListener('click', function (e) {
    var g = e.target.closest('[data-g]');
    if (g) { var o = !g.classList.contains('open'); g.classList.toggle('open', o); g.setAttribute('aria-expanded', o); g.nextElementSibling.classList.toggle('open', o); }
  });
  $('#burger').onclick = function () { var o = side.classList.toggle('open'); $('#scrim').classList.toggle('on', o); };
  $('#scrim').onclick = closeSide;
  function setCol(c) { document.body.classList.toggle('sb-c', c); store('nh_col', c ? '1' : '0'); }
  side.addEventListener('mouseenter', function () { if (!noPeek) side.classList.add('peek'); });
  side.addEventListener('mouseleave', function () { side.classList.remove('peek'); noPeek = false; });
  side.addEventListener('focusin', function () { if (!noPeek) side.classList.add('peek'); });
  side.addEventListener('focusout', function (e) { if (!side.contains(e.relatedTarget)) side.classList.remove('peek'); });
  $('#collapseBtn').onclick = function () { var c = !document.body.classList.contains('sb-c'); noPeek = c; side.classList.remove('peek'); setCol(c); };

  /* ---------- modal ---------- */
  var ov = $('#ov'), modal = $('#modal');
  function closeM() { ov.classList.remove('on'); }
  NH.closeModal = closeM;
  ov.addEventListener('mousedown', function (e) { if (e.target === ov) closeM(); });
  function openHtml(html) {
    modal.innerHTML = html;
    var w = $('[data-w]', modal); modal.style.maxWidth = w ? w.getAttribute('data-w') : '720px';
    ov.classList.add('on'); bindModal();
    var f = $('input:not([type=hidden]):not([type=checkbox]),select,textarea', modal); f && setTimeout(function () { f.focus(); }, 60);
  }
  function openModal(url) {
    closeDD(); closeSide();
    modal.innerHTML = '<div class="mload">' + T('Inapakia…') + '</div>'; modal.style.maxWidth = '420px'; ov.classList.add('on');
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw r.status; return r.text(); }).then(openHtml)
      .catch(function (s) { closeM(); sw({ icon: 'error', title: 'Imeshindwa kufungua', text: s === 403 ? 'Huna ruhusa ya kufanya hivi.' : 'Jaribu tena.' }); });
  }
  NH.openModal = openModal;
  document.addEventListener('click', function (e) {
    var m = e.target.closest('[data-modal]');
    if (m) { e.preventDefault(); openModal(m.getAttribute('data-modal')); return; }
    if (e.target.closest('[data-close]')) { closeM(); return; }
    var d = e.target.closest('[data-del]');
    if (d) { e.preventDefault(); del(d); }
  });
  function del(b) {
    sw({ icon: 'warning', title: 'Futa "' + (b.getAttribute('data-name') || 'kipengee hiki') + '"?', text: b.getAttribute('data-text') || 'Kitendo hiki hakirudishwi.', showCancelButton: true, confirmButtonText: 'Ndiyo, futa', cancelButtonText: 'Ghairi', confirmButtonColor: '#EC1F00' })
      .then(function (r) {
        if (!r.isConfirmed) return;
        var fd = new FormData(); fd.append('_method', 'DELETE'); fd.append('_token', NH.csrf);
        send(b.getAttribute('data-del'), fd).then(function (res) {
          if (res.ok) { sw({ icon: 'success', title: res.json.message || 'Imefutwa', timer: 1500, showConfirmButton: false }).then(function () { location.reload(); }); }
          else sw({ icon: 'error', title: 'Haikufanikiwa', text: (res.json && res.json.message) || 'Jaribu tena.' });
        });
      });
  }
  function send(url, fd) {
    return fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': NH.csrf }, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, json: j }; }); });
  }
  function bindModal() {
    $$('form[data-ajax]', modal).forEach(function (f) {
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = $('[type=submit]', modal) || $('[type=submit][form="' + f.id + '"]'), msg = f.getAttribute('data-ok') || 'Imehifadhiwa';
        $$('.err', f).forEach(function (x) { x.textContent = ''; }); $$('.bad', f).forEach(function (x) { x.classList.remove('bad'); });
        btn && btn.setAttribute('disabled', 'disabled');
        send(f.action, new FormData(f)).then(function (res) {
          btn && btn.removeAttribute('disabled');
          if (res.status === 422) {
            var errs = res.json.errors || {}, first = null;
            Object.keys(errs).forEach(function (k) {
              var el = $('[data-err="' + k + '"]', f), inp = f.elements[k]; if (el) el.textContent = errs[k][0];
              if (inp && inp.classList) { inp.classList.add('bad'); first = first || inp; }
            });
            if (first) { var pn = first.closest && first.closest('[data-pane]'); if (pn) { var tb = $('[data-tab="' + pn.getAttribute('data-pane') + '"]', modal); tb && tb.click(); } first.focus && first.focus(); }
            sw({ icon: 'error', title: 'Kuna kosa kwenye fomu', text: res.json.message || 'Angalia sehemu zilizoonyeshwa.', timer: 2600, showConfirmButton: false });
          } else if (res.ok) {
            var j = res.json || {};
            closeM();
            sw({ icon: 'success', title: j.message || msg, text: j.text || '', timer: 1800, timerProgressBar: true, showConfirmButton: false }).then(function () {
              if (j.logout) location.href = j.logout; else if (j.redirect) location.href = j.redirect; else if (!j.stay) location.reload();
            });
          } else {
            sw({ icon: 'error', title: 'Haikufanikiwa', text: (res.json && res.json.message) || (res.status === 403 ? 'Huna ruhusa ya kufanya hivi.' : 'Jaribu tena.') });
          }
        });
      });
    });
    var bt = $('#b2', modal), rt = $('#rt', modal);
    if (bt && rt) { var upd = function () { var n = bt.value.replace(/<[^>]*>/g, ' ').trim().split(/\s+/).filter(Boolean).length; rt.textContent = Math.max(n ? 1 : 0, Math.round(n / 200)) + ' ' + T('dakika'); }; bt.addEventListener('input', upd); upd(); }
    $$('input[type=file][data-preview]', modal).forEach(function (inp) {
      inp.addEventListener('change', function () {
        var im = document.getElementById(inp.getAttribute('data-preview')), f = inp.files && inp.files[0];
        if (!im || !f) return; im.src = URL.createObjectURL(f); im.style.display = '';
      });
    });
    $$('[data-count-for]', modal).forEach(function (c) {
      var t = document.getElementById(c.getAttribute('data-count-for')), mx = +c.getAttribute('data-max');
      var u = function () { c.textContent = t.value.length + ' / ' + mx; c.style.color = t.value.length > mx ? 'var(--red)' : ''; }; t.addEventListener('input', u); u();
    });
    $$('[data-tab]', modal).forEach(function (b) {
      b.onclick = function () {
        $$('[data-tab]', modal).forEach(function (x) { x.setAttribute('aria-selected', x === b); });
        $$('[data-pane]', modal).forEach(function (p) { p.style.display = p.getAttribute('data-pane') === b.getAttribute('data-tab') ? '' : 'none'; });
      };
    });
  }

  /* ---------- flash + forced password change ---------- */
  if (NH.err) sw({ icon: 'error', title: NH.err, confirmButtonText: 'OK' });
  if (NH.flash) sw({ icon: 'success', title: NH.flash, timer: 2000, showConfirmButton: false, timerProgressBar: true });
  if (NH.forcePw) setTimeout(function () { openModal(NH.pwUrl); }, 400);

  /* ---------- charts (used by the dashboard) ---------- */
  var svgNS = function (w, h, inner) { return '<svg class="chart" viewBox="0 0 ' + w + ' ' + h + '" role="img">' + inner + '</svg>'; };
  NH.line = function (el, labels, vals, color, opts) {
    if (!el) return;
    opts = opts || {};
    color = color || 'var(--pri)';
    var uid = 'lg_' + Math.random().toString(36).slice(2, 8);
    var W = 620, H = 260, L = 40, B = 26, T = 10, R = 10, n = Math.max(1, vals.length);
    var safeVals = vals.length ? vals : [0];
    var mx = opts.max || Math.max.apply(null, safeVals.concat([4])), step = opts.max ? (mx / 4) : Math.ceil(mx / 4); mx = step * 4;
    var X = function (i) { return L + (W - L - R) * (n === 1 ? .5 : i / (n - 1)); }, Y = function (v) { return T + (H - T - B) * (1 - v / mx); };
    var g = '';
    for (var k = 0; k <= 4; k++) { var yv = Math.round(step * k); g += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(yv) + '" y2="' + Y(yv) + '" stroke="var(--grid)"/><text x="' + (L - 6) + '" y="' + (Y(yv) + 3) + '" text-anchor="end">' + yv + (opts.suffix || '') + '</text>'; }
    var pts = safeVals.map(function (v, i) { return [X(i), Y(v)]; }), d = 'M' + pts[0][0] + ',' + pts[0][1];
    for (var i = 1; i < n; i++) { var p = pts[i - 1], q = pts[i], mxp = (p[0] + q[0]) / 2; d += ' C' + mxp + ',' + p[1] + ' ' + mxp + ',' + q[1] + ' ' + q[0] + ',' + q[1]; }
    var area = d + ' L' + X(n - 1) + ',' + (H - B) + ' L' + X(0) + ',' + (H - B) + 'Z';
    var every = Math.max(1, Math.ceil(n / 7));
    var xl = labels.map(function (t, i) { return i % every ? '' : '<text x="' + X(i) + '" y="' + (H - 6) + '" text-anchor="middle">' + esc(t) + '</text>'; }).join('');
    var dots = pts.map(function (p, i) { return '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="3.5" fill="var(--card)" stroke="' + color + '" stroke-width="2" data-i="' + i + '" style="cursor:pointer"/>'; }).join('');
    el.innerHTML = '<div class="tip"></div>' + svgNS(W, H, '<defs><linearGradient id="' + uid + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + color + '" stop-opacity=".22"/><stop offset="1" stop-color="' + color + '" stop-opacity="0"/></linearGradient></defs>' + g + '<path d="' + area + '" fill="url(#' + uid + ')"/><path class="line-a" d="' + d + '" stroke="' + color + '" pathLength="1"/>' + dots + xl);
    var tip = $('.tip', el), svg = $('svg', el);
    $$('circle', el).forEach(function (c) {
      c.addEventListener('mouseenter', function () { var i = +c.getAttribute('data-i'), r = svg.getBoundingClientRect(), s = r.width / W; tip.textContent = (labels[i] || '') + ': ' + safeVals[i] + (opts.suffix || ''); tip.style.left = Math.max(4, Math.min(r.width - 90, pts[i][0] * s - tip.offsetWidth / 2)) + 'px'; tip.style.top = Math.max(0, pts[i][1] * s - 40) + 'px'; tip.style.opacity = 1; });
      c.addEventListener('mouseleave', function () { tip.style.opacity = 0; });
    });
  };
  NH.bars = function (el, rows, color) {
    color = color || 'var(--pri)';
    var mx = Math.max.apply(null, rows.map(function (r) { return r[1]; }).concat([1]));
    el.innerHTML = rows.map(function (r) { return '<div style="margin:10px 0"><div style="display:flex;justify-content:space-between;font-size:12px;gap:10px"><span style="font-weight:700;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + esc(r[0]) + '</span><span style="color:var(--mut)">' + r[1] + '</span></div><div style="height:8px;border-radius:99px;background:var(--hov);margin-top:4px;overflow:hidden"><div style="height:100%;width:' + (r[1] / mx * 100) + '%;background:' + color + ';border-radius:99px;transition:width .8s cubic-bezier(.4,0,.2,1)"></div></div></div>'; }).join('');
  };
  NH.donut = function (el, rows) {
    var cols = ['var(--pri)', '#7B3FE4', 'var(--grn)', 'var(--org)', 'var(--cy)'], tot = rows.reduce(function (a, r) { return a + r[1]; }, 0), R = 52, C = 2 * Math.PI * R, off = 0, s = '';
    rows.forEach(function (r, i) { var len = tot ? r[1] / tot * C : 0; s += '<circle cx="70" cy="70" r="' + R + '" fill="none" stroke="' + cols[i % 5] + '" stroke-width="16" stroke-dasharray="' + len + ' ' + (C - len) + '" stroke-dashoffset="' + (-off) + '" transform="rotate(-90 70 70)"/>'; off += len; });
    if (!tot) s = '<circle cx="70" cy="70" r="' + R + '" fill="none" stroke="var(--hov)" stroke-width="16"/>';
    el.innerHTML = '<div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap"><svg viewBox="0 0 140 140" style="width:140px;height:140px;flex:none">' + s + '<text x="70" y="68" text-anchor="middle" style="font:800 20px var(--font);fill:var(--tx)">' + tot + '</text><text x="70" y="84" text-anchor="middle">' + T('jumla') + '</text></svg><div style="flex:1;min-width:120px">' + rows.map(function (r, i) { return '<div class="lg-row"><i style="background:' + cols[i % 5] + '"></i>' + esc(r[0]) + '<span>' + r[1] + '</span></div>'; }).join('') + '</div></div>';
  };
  /* multi-series smooth lines (opts.pct => 0-100% axis), grouped bars, gauge, sparkline */
  var CL = ['var(--pri)', '#9DB6FF', 'var(--cy)'];
  NH.multi = function (el, labels, series, opts) {
    opts = opts || {}; var W = 620, H = opts.h || 240, L = 38, B = 26, T = 10, R = 10, n = labels.length, all = [];
    series.forEach(function (s) { all = all.concat(s.vals); });
    var mx = opts.pct ? 100 : Math.max.apply(null, all.concat([4])), step = opts.pct ? 25 : Math.ceil(mx / 4); mx = step * 4;
    var X = function (i) { return L + (W - L - R) * (n === 1 ? .5 : i / (n - 1)); }, Y = function (v) { return T + (H - T - B) * (1 - v / mx); }, g = '';
    for (var k = 0; k <= 4; k++) { var yv = step * k; g += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(yv) + '" y2="' + Y(yv) + '" stroke="var(--grid)"/><text x="' + (L - 6) + '" y="' + (Y(yv) + 3) + '" text-anchor="end">' + yv + (opts.pct ? '%' : '') + '</text>'; }
    var every = Math.max(1, Math.ceil(n / 6)), xl = labels.map(function (t, i) { return i % every ? '' : '<text x="' + X(i) + '" y="' + (H - 6) + '" text-anchor="middle">' + esc(t) + '</text>'; }).join(''), paths = '';
    series.forEach(function (s, si) {
      var c = s.color || CL[si % 3], p = s.vals.map(function (v, i) { return [X(i), Y(v)]; }), d = 'M' + p[0][0] + ',' + p[0][1];
      for (var i = 1; i < n; i++) { var a = p[i - 1], b = p[i], m = (a[0] + b[0]) / 2; d += ' C' + m + ',' + a[1] + ' ' + m + ',' + b[1] + ' ' + b[0] + ',' + b[1]; }
      paths += '<path class="line-a" d="' + d + '" stroke="' + c + '" pathLength="1" style="stroke-width:' + (si ? 2 : 2.6) + '"/>';
      if (opts.dots) p.forEach(function (q) { paths += '<circle cx="' + q[0] + '" cy="' + q[1] + '" r="3.3" fill="var(--card)" stroke="' + c + '" stroke-width="2"/>'; });
    });
    var lg = series.length > 1 || opts.legend ? '<div class="lgd">' + series.map(function (s, i) { return '<span><i style="background:' + (s.color || CL[i % 3]) + '"></i>' + esc(s.name) + '</span>'; }).join('') + '</div>' : '';
    el.innerHTML = lg + svgNS(W, H, g + paths + xl);
  };
  NH.gbars = function (el, labels, series) {
    var W = 620, H = 250, L = 34, B = 26, T = 10, R = 8, all = []; series.forEach(function (s) { all = all.concat(s.vals); });
    var mx = Math.max.apply(null, all.concat([4])), step = Math.ceil(mx / 4); mx = step * 4;
    var Y = function (v) { return T + (H - T - B) * (1 - v / mx); }, g = '', n = labels.length, cw = (W - L - R) / n, bw = Math.min(14, cw / (series.length + 1.2));
    for (var k = 0; k <= 4; k++) { var yv = step * k; g += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(yv) + '" y2="' + Y(yv) + '" stroke="var(--grid)"/><text x="' + (L - 6) + '" y="' + (Y(yv) + 3) + '" text-anchor="end">' + yv + '</text>'; }
    labels.forEach(function (lb, i) {
      var x0 = L + cw * i + cw / 2 - bw * series.length / 2 - (series.length - 1) * 1.5;
      series.forEach(function (s, si) { var v = s.vals[i], x = x0 + si * (bw + 3); g += '<rect x="' + x + '" y="' + Y(v) + '" width="' + bw + '" height="' + (H - B - Y(v)) + '" rx="3" fill="' + (s.color || CL[si % 3]) + '"><title>' + esc(s.name) + ' ' + esc(lb) + ': ' + v + '</title></rect>'; });
      g += '<text x="' + (L + cw * i + cw / 2) + '" y="' + (H - 6) + '" text-anchor="middle">' + esc(lb) + '</text>';
    });
    el.innerHTML = '<div class="lgd">' + series.map(function (s, i) { return '<span><i style="background:' + (s.color || CL[i % 3]) + '"></i>' + esc(s.name) + '</span>'; }).join('') + '</div>' + svgNS(W, H, g);
  };
  NH.gauge = function (el, pct) {
    var R = 50, C = Math.PI * R, len = C * Math.max(0, Math.min(100, pct)) / 100;
    el.innerHTML = '<svg viewBox="0 0 130 78" style="width:150px;display:block;margin:6px auto"><path d="M15,68 A50,50 0 0 1 115,68" fill="none" stroke="var(--hov)" stroke-width="14" stroke-linecap="round"/><path d="M15,68 A50,50 0 0 1 115,68" fill="none" stroke="var(--pri)" stroke-width="14" stroke-linecap="round" stroke-dasharray="' + len + ' ' + C + '"/><text x="65" y="66" text-anchor="middle" style="font:800 18px var(--font);fill:var(--tx)">' + pct + '%</text></svg>';
  };
  NH.spark = function (el, vals) {
    var mx = Math.max.apply(null, vals.concat([1])), w = 100 / vals.length;
    el.innerHTML = '<svg viewBox="0 0 100 40" preserveAspectRatio="none" style="width:100%;height:56px;display:block">' + vals.map(function (v, i) { var h = Math.max(2, v / mx * 38); return '<rect x="' + (i * w + w * .2) + '" y="' + (40 - h) + '" width="' + w * .6 + '" height="' + h + '" rx="1.2" fill="' + (i % 2 ? '#9DB6FF' : 'var(--pri)') + '"/>'; }).join('') + '</svg>';
  };

  /* ---------- Enterprise Animated Charts: Area, Pie, Horizontal Bars, Stacked Bars, Funnel ---------- */
  NH.area = function (el, labels, vals, opts) {
    if (!el) return;
    opts = opts || {};
    var color = opts.color || '#2563eb', uid = 'ag_' + Math.random().toString(36).slice(2, 8);
    var W = 620, H = opts.h || 240, L = 40, B = 28, T = 14, R = 12;
    var n = Math.max(1, labels.length), safeVals = vals.length ? vals : [0];
    var mx = Math.max.apply(null, safeVals.concat([4])), step = Math.ceil(mx / 4); mx = step * 4;
    var X = function (i) { return L + (W - L - R) * (n === 1 ? .5 : i / (n - 1)); };
    var Y = function (v) { return T + (H - T - B) * (1 - v / mx); };
    var g = '';
    for (var k = 0; k <= 4; k++) {
      var yv = step * k;
      g += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(yv) + '" y2="' + Y(yv) + '" stroke="var(--grid)" stroke-dasharray="3 3"/><text x="' + (L - 7) + '" y="' + (Y(yv) + 3) + '" text-anchor="end">' + yv + (opts.suffix || '') + '</text>';
    }
    var pts = safeVals.map(function (v, i) { return [X(i), Y(v)]; });
    var d = 'M' + pts[0][0] + ',' + pts[0][1];
    for (var i = 1; i < pts.length; i++) {
      var a = pts[i - 1], b = pts[i], m = (a[0] + b[0]) / 2;
      d += ' C' + m + ',' + a[1] + ' ' + m + ',' + b[1] + ' ' + b[0] + ',' + b[1];
    }
    var areaD = d + ' L' + pts[pts.length - 1][0] + ',' + (H - B) + ' L' + pts[0][0] + ',' + (H - B) + 'Z';
    var every = Math.max(1, Math.ceil(n / 7));
    var xl = labels.map(function (t, i) { return i % every ? '' : '<text x="' + X(i) + '" y="' + (H - 6) + '" text-anchor="middle">' + esc(t) + '</text>'; }).join('');
    var dots = pts.map(function (p, i) { return '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="3.6" fill="var(--card)" stroke="' + color + '" stroke-width="2.2" data-i="' + i + '" style="cursor:pointer"/>'; }).join('');
    el.innerHTML = '<div class="tip"></div>' + svgNS(W, H,
      '<defs><linearGradient id="' + uid + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + color + '" stop-opacity=".30"/><stop offset="1" stop-color="' + color + '" stop-opacity=".02"/></linearGradient></defs>' +
      g + '<path d="' + areaD + '" fill="url(#' + uid + ')" style="opacity:0;animation:nhFadeIn .7s ease forwards"/>' +
      '<path class="line-a" d="' + d + '" stroke="' + color + '" pathLength="1" style="stroke-width:2.6"/>' + dots + xl);
    var tip = $('.tip', el), svg = $('svg', el);
    $$('circle', el).forEach(function (c) {
      c.addEventListener('mouseenter', function () {
        var i = +c.getAttribute('data-i'), r = svg.getBoundingClientRect(), s = r.width / W;
        tip.textContent = labels[i] + ': ' + safeVals[i] + (opts.suffix || '');
        tip.style.left = Math.max(4, Math.min(r.width - 90, pts[i][0] * s - tip.offsetWidth / 2)) + 'px';
        tip.style.top = Math.max(0, pts[i][1] * s - 38) + 'px';
        tip.style.opacity = 1;
      });
      c.addEventListener('mouseleave', function () { tip.style.opacity = 0; });
    });
  };

  NH.pie = function (el, rows, opts) {
    if (!el) return;
    opts = opts || {};
    var cols = opts.colors || ['#2563eb', '#d91c24', '#16a34a', '#f59e0b', '#7c3aed', '#0891b2'];
    var tot = rows.reduce(function (a, r) { return a + (+r[1] || 0); }, 0);
    var cx = 80, cy = 80, R = 64, angle = -Math.PI / 2, slices = '';
    if (!tot) {
      slices = '<circle cx="80" cy="80" r="' + R + '" fill="var(--hov)"/>' +
               '<text x="80" y="84" text-anchor="middle" style="font:600 11px var(--font);fill:var(--mut)">No data yet</text>';
    } else {
      rows.forEach(function (r, i) {
        var v = +r[1] || 0;
        if (v <= 0) return;
        var frac = v / tot, sweep = frac * Math.PI * 2;
        if (frac >= 0.999) {
          slices += '<circle cx="' + cx + '" cy="' + cy + '" r="' + R + '" fill="' + cols[i % cols.length] + '"><title>' + esc(r[0]) + ': ' + v + ' (100%)</title></circle>';
        } else {
          var x1 = cx + R * Math.cos(angle), y1 = cy + R * Math.sin(angle);
          var x2 = cx + R * Math.cos(angle + sweep), y2 = cy + R * Math.sin(angle + sweep);
          var large = sweep > Math.PI ? 1 : 0;
          var p = 'M' + cx + ',' + cy + ' L' + x1.toFixed(2) + ',' + y1.toFixed(2) + ' A' + R + ',' + R + ' 0 ' + large + ',1 ' + x2.toFixed(2) + ',' + y2.toFixed(2) + ' Z';
          slices += '<path d="' + p + '" fill="' + cols[i % cols.length] + '" stroke="var(--card)" stroke-width="2" style="transition:transform .2s ease;transform-origin:80px 80px;cursor:pointer"><title>' + esc(r[0]) + ': ' + v + ' (' + Math.round(frac * 100) + '%)</title></path>';
        }
        angle += sweep;
      });
    }
    var legend = rows.map(function (r, i) {
      var v = +r[1] || 0, pct = tot ? Math.round(v / tot * 100) : 0;
      return '<div class="lg-row"><i style="background:' + cols[i % cols.length] + '"></i><span>' + esc(r[0]) + '</span><strong>' + v.toLocaleString() + ' <small style="color:var(--mut);font-weight:500">(' + pct + '%)</small></strong></div>';
    }).join('');
    el.innerHTML = '<div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap"><svg viewBox="0 0 160 160" style="width:158px;height:158px;flex:none;filter:drop-shadow(0 4px 10px rgba(15,23,42,.08))">' + slices + '</svg><div style="flex:1;min-width:140px">' + legend + '</div></div>';
  };

  NH.hbars = function (el, rows, opts) {
    if (!el) return;
    opts = opts || {};
    var color = opts.color || 'linear-gradient(90deg, #2563eb, #3b82f6)';
    if (!rows || !rows.length) {
      el.innerHTML = '<div class="empty" style="padding:20px 10px">' + esc(opts.empty || 'No records tracked in this period yet.') + '</div>';
      return;
    }
    var mx = Math.max.apply(null, rows.map(function (r) { return +r[1] || 0; }).concat([1]));
    el.innerHTML = rows.map(function (r, idx) {
      var v = +r[1] || 0, pct = Math.max(4, Math.round((v / mx) * 100));
      var sub = r[2] ? ' <span style="color:var(--mut);font-weight:500;font-size:11px">' + esc(r[2]) + '</span>' : '';
      return '<div style="margin:10px 0">' +
        '<div style="display:flex;justify-content:space-between;align-items:center;font-size:12.5px;gap:10px;margin-bottom:5px">' +
          '<span style="font-weight:600;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + esc(r[0]) + sub + '</span>' +
          '<span style="font-weight:700;color:var(--tx);flex:none">' + v.toLocaleString() + (opts.suffix || '') + '</span>' +
        '</div>' +
        '<div style="height:9px;border-radius:99px;background:var(--hov);overflow:hidden">' +
          '<div class="nh-hbar-fill" style="height:100%;width:0%;background:' + color + ';border-radius:99px;transition:width .75s cubic-bezier(.22,1,.36,1) ' + (idx * 60) + 'ms" data-w="' + pct + '%"></div>' +
        '</div></div>';
    }).join('');
    requestAnimationFrame(function () {
      $$('.nh-hbar-fill', el).forEach(function (bar) { bar.style.width = bar.getAttribute('data-w'); });
    });
  };

  NH.sbars = function (el, labels, series) {
    if (!el) return;
    if (!labels || !labels.length) {
      el.innerHTML = '<div class="empty" style="padding:22px 10px">No editor review activity logged yet. Actions will appear here as editors approve, revise, or reject stories.</div>';
      return;
    }
    var W = 620, H = 250, L = 36, B = 32, T = 14, R = 10, n = labels.length;
    var totals = labels.map(function (_, i) { return series.reduce(function (acc, s) { return acc + (+s.vals[i] || 0); }, 0); });
    var mx = Math.max.apply(null, totals.concat([4])), step = Math.ceil(mx / 4); mx = step * 4;
    var Y = function (v) { return T + (H - T - B) * (1 - v / mx); };
    var g = '', cw = (W - L - R) / n, bw = Math.min(34, cw * 0.52);
    for (var k = 0; k <= 4; k++) {
      var yv = step * k;
      g += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(yv) + '" y2="' + Y(yv) + '" stroke="var(--grid)" stroke-dasharray="3 3"/><text x="' + (L - 6) + '" y="' + (Y(yv) + 3) + '" text-anchor="end">' + yv + '</text>';
    }
    labels.forEach(function (lb, i) {
      var x = L + cw * i + (cw - bw) / 2, acc = 0;
      series.forEach(function (s, si) {
        var v = +s.vals[i] || 0;
        if (v <= 0) return;
        var yTop = Y(acc + v), yBot = Y(acc), h = Math.max(2, yBot - yTop);
        g += '<rect x="' + x.toFixed(1) + '" y="' + yTop.toFixed(1) + '" width="' + bw.toFixed(1) + '" height="' + h.toFixed(1) + '" rx="3" fill="' + (s.color || CL[si % 3]) + '"><title>' + esc(lb) + ' — ' + esc(s.name) + ': ' + v + '</title></rect>';
        acc += v;
      });
      g += '<text x="' + (L + cw * i + cw / 2).toFixed(1) + '" y="' + (H - 8) + '" text-anchor="middle">' + esc(lb) + '</text>';
    });
    el.innerHTML = '<div class="lgd">' + series.map(function (s, i) { return '<span><i style="background:' + (s.color || CL[i % 3]) + '"></i>' + esc(s.name) + '</span>'; }).join('') + '</div>' + svgNS(W, H, g);
  };

  NH.funnel = function (el, stages) {
    if (!el) return;
    var cols = ['#1e3a8a', '#2563eb', '#0891b2', '#16a34a'];
    var maxVal = Math.max.apply(null, stages.map(function (s) { return +s.value || 0; }).concat([1]));
    var firstVal = Math.max(1, +stages[0].value || 1);
    el.innerHTML = '<div style="display:flex;flex-direction:column;gap:10px;padding:6px 0">' + stages.map(function (st, i) {
      var v = +st.value || 0;
      var widthPct = Math.max(28, Math.round((v / maxVal) * 100));
      var convPct = stages[0].value > 0 ? Math.round((v / firstVal) * 100) : 0;
      return '<div style="display:flex;flex-direction:column;align-items:center">' +
        '<div class="nh-funnel-bar" data-w="' + widthPct + '%" style="width:20%;min-height:42px;border-radius:10px;background:' + cols[i % cols.length] + ';color:#fff;padding:8px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px;box-shadow:0 6px 16px rgba(15,23,42,.10);transition:width .75s cubic-bezier(.22,1,.36,1) ' + (i * 90) + 'ms">' +
          '<span style="font-size:12.5px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(st.label) + '</span>' +
          '<span style="font-size:13px;font-weight:800;white-space:nowrap">' + v.toLocaleString() + ' <small style="opacity:.85;font-weight:600">(' + convPct + '%)</small></span>' +
        '</div></div>';
    }).join('') + '</div>';
    requestAnimationFrame(function () {
      $$('.nh-funnel-bar', el).forEach(function (bar) { bar.style.width = bar.getAttribute('data-w'); });
    });
  };

  /* ---------- 3D Tilted Donut Ring Chart (Executive Publication Breakdown UI) ---------- */
  NH.donut3d = function (el, rows, opts) {
    if (!el) return;
    opts = opts || {};
    var pal = opts.palette || [
      ['#a3d39c', '#79a473', '#678d62'],
      ['#b9d0f7', '#89a0c7', '#748ab0'],
      ['#f7e7b4', '#c9b57d', '#b09d68'],
      ['#f2c2c6', '#c48f94', '#ad797e'],
      ['#c7b6ec', '#9684bc', '#7f6da5'],
      ['#8f79c4', '#66509a', '#533f83']
    ];
    var clean = (rows || []).filter(function (r) { return (+r[1] || 0) > 0; });
    var tot = clean.reduce(function (a, r) { return a + (+r[1] || 0); }, 0);
    if (!tot) {
      el.innerHTML = '<div class="empty" style="padding:28px 12px">' + esc(opts.empty || 'No publication data recorded yet.') + '</div>';
      return;
    }

    var cx = 210, cy = 114, rx = 136, ry = 82, irx = 66, iry = 40, H = 22;
    var pt = function (a, rX, rY, dy) { return [(cx + rX * Math.cos(a)).toFixed(2), (cy + (dy || 0) + rY * Math.sin(a)).toFixed(2)]; };
    var TAU = Math.PI * 2;
    var start = -Math.PI / 2;
    var slices = clean.map(function (r, idx) {
      var v = +r[1] || 0, frac = v / tot, sweep = frac * TAU;
      var s = { label: r[0], val: v, frac: frac, pct: (frac * 100).toFixed(1), a0: start, a1: start + sweep, c: pal[idx % pal.length] };
      start += sweep;
      return s;
    });

    // Clip an angle interval [a0, a1] against [lo, hi] modulo 2*PI
    function clipRanges(a0, a1, lo, hi) {
      var res = [];
      for (var shift = -TAU; shift <= TAU; shift += TAU) {
        var s = Math.max(a0 + shift, lo), e = Math.min(a1 + shift, hi);
        if (e - s > 0.002) res.push([s, e]);
      }
      return res;
    }

    var innerWalls = '', outerWalls = '', topFaces = '', labelsSvg = '';

    slices.forEach(function (s, idx) {
      // 1. Inner back wall visible through the donut hole (angles in [PI, 2*PI])
      clipRanges(s.a0, s.a1, Math.PI, TAU).forEach(function (rg) {
        var p0 = pt(rg[0], irx, iry, 0), p1 = pt(rg[1], irx, iry, 0);
        var b1 = pt(rg[1], irx, iry, H), b0 = pt(rg[0], irx, iry, H);
        var lg = (rg[1] - rg[0]) > Math.PI ? 1 : 0;
        var d = 'M' + p0[0] + ',' + p0[1] + ' A' + irx + ',' + iry + ' 0 ' + lg + ',1 ' + p1[0] + ',' + p1[1] +
                ' L' + b1[0] + ',' + b1[1] + ' A' + irx + ',' + iry + ' 0 ' + lg + ',0 ' + b0[0] + ',' + b0[1] + ' Z';
        innerWalls += '<path d="' + d + '" fill="' + s.c[2] + '"/>';
      });

      // 2. Outer front extruded 3D wall (angles in [0, PI])
      clipRanges(s.a0, s.a1, 0, Math.PI).forEach(function (rg) {
        var p0 = pt(rg[0], rx, ry, 0), p1 = pt(rg[1], rx, ry, 0);
        var b1 = pt(rg[1], rx, ry, H), b0 = pt(rg[0], rx, ry, H);
        var lg = (rg[1] - rg[0]) > Math.PI ? 1 : 0;
        var d = 'M' + p0[0] + ',' + p0[1] + ' A' + rx + ',' + ry + ' 0 ' + lg + ',1 ' + p1[0] + ',' + p1[1] +
                ' L' + b1[0] + ',' + b1[1] + ' A' + rx + ',' + ry + ' 0 ' + lg + ',0 ' + b0[0] + ',' + b0[1] + ' Z';
        outerWalls += '<path d="' + d + '" fill="' + s.c[1] + '"/>';
      });

      // 3. Top flat ring face
      var dTop;
      if (s.frac >= 0.999) {
        dTop = 'M' + (cx + rx) + ',' + cy + ' A' + rx + ',' + ry + ' 0 1,0 ' + (cx - rx) + ',' + cy + ' A' + rx + ',' + ry + ' 0 1,0 ' + (cx + rx) + ',' + cy +
               ' M' + (cx + irx) + ',' + cy + ' A' + irx + ',' + iry + ' 0 1,1 ' + (cx - irx) + ',' + cy + ' A' + irx + ',' + iry + ' 0 1,1 ' + (cx + irx) + ',' + cy + ' Z';
      } else {
        var o0 = pt(s.a0, rx, ry, 0), o1 = pt(s.a1, rx, ry, 0);
        var i1 = pt(s.a1, irx, iry, 0), i0 = pt(s.a0, irx, iry, 0);
        var lg2 = (s.a1 - s.a0) > Math.PI ? 1 : 0;
        dTop = 'M' + o0[0] + ',' + o0[1] + ' A' + rx + ',' + ry + ' 0 ' + lg2 + ',1 ' + o1[0] + ',' + o1[1] +
               ' L' + i1[0] + ',' + i1[1] + ' A' + irx + ',' + iry + ' 0 ' + lg2 + ',0 ' + i0[0] + ',' + i0[1] + ' Z';
      }
      topFaces += '<path class="nh-d3-slice" data-si="' + idx + '" d="' + dTop + '" fill="' + s.c[0] + '" stroke="rgba(255,255,255,.35)" stroke-width="0.9" fill-rule="evenodd" style="cursor:pointer;transition:filter .18s ease"/>';

      // 4. Crisp bold percentage label on slice (>= 5%)
      if (s.frac >= 0.05) {
        var mid = (s.a0 + s.a1) / 2;
        var lp = pt(mid, (rx + irx) / 2, (ry + iry) / 2, 3);
        labelsSvg += '<text x="' + lp[0] + '" y="' + lp[1] + '" text-anchor="middle" style="font:800 13px var(--font);fill:#111827;pointer-events:none">' + s.pct + '%</text>';
      }
    });

    var legend = '<div style="display:flex;flex-wrap:wrap;justify-content:center;gap:10px 18px;margin-top:8px;padding:4px 6px">' +
      slices.map(function (s) {
        return '<span style="display:inline-flex;align-items:center;gap:7px;font-size:12.5px;font-weight:600;color:var(--tx)">' +
          '<i style="width:10px;height:10px;border-radius:50%;display:inline-block;background:' + s.c[0] + ';box-shadow:0 0 0 1px rgba(15,23,42,.12)"></i>' +
          esc(s.label) + ' <small style="color:var(--mut);font-weight:600">(' + s.val.toLocaleString() + ')</small></span>';
      }).join('') + '</div>';

    var svg = '<svg class="chart" viewBox="0 0 420 232" role="img" style="max-width:440px;margin:0 auto;display:block;animation:nhFadeIn .6s ease">' +
      '<ellipse cx="210" cy="144" rx="134" ry="78" fill="rgba(15,23,42,.07)"/>' +
      innerWalls + outerWalls + topFaces + labelsSvg + '</svg>';

    el.innerHTML = '<div style="position:relative"><div class="tip"></div>' + svg + legend + '</div>';
    var tip = $('.tip', el), wrap = el.firstChild;
    $$('.nh-d3-slice', el).forEach(function (p) {
      p.addEventListener('mouseenter', function (e) {
        var s = slices[+p.getAttribute('data-si')];
        p.style.filter = 'brightness(1.06)';
        tip.textContent = s.label + ': ' + s.val.toLocaleString() + ' (' + s.pct + '%)';
        var br = wrap.getBoundingClientRect();
        tip.style.left = Math.max(8, Math.min(br.width - 140, e.clientX - br.left - 55)) + 'px';
        tip.style.top = Math.max(4, e.clientY - br.top - 42) + 'px';
        tip.style.opacity = 1;
      });
      p.addEventListener('mousemove', function (e) {
        var br = wrap.getBoundingClientRect();
        tip.style.left = Math.max(8, Math.min(br.width - 140, e.clientX - br.left - 55)) + 'px';
        tip.style.top = Math.max(4, e.clientY - br.top - 42) + 'px';
      });
      p.addEventListener('mouseleave', function () {
        p.style.filter = '';
        tip.style.opacity = 0;
      });
    });
  };

  /* ---- Interactive Segmented Inquiries Ring Chart (distinct colors, center total, hover %, click count, legend) ---- */
  NH.inquiryRing = function (el, segments, opts) {
    if (!el) return;
    opts = opts || {};
    var items = (segments || []).map(function (s) {
      return {
        key: s.key || '',
        label: s.label || '',
        value: Math.max(0, Number(s.value || 0)),
        color: s.color || '#2563EB'
      };
    });
    var total = items.reduce(function (a, b) { return a + b.value; }, 0);
    var cx = 160, cy = 160, outerR = 104, innerR = 64, tickR1 = 118, tickR2 = 128;

    // Subtle precision outer tick marks (inspired by high-tech segmented ring UI)
    var ticks = '<circle cx="' + cx + '" cy="' + cy + '" r="' + tickR1 + '" fill="none" stroke="rgba(148,163,184,.28)" stroke-width="1"/>' +
                '<circle cx="' + cx + '" cy="' + cy + '" r="' + (tickR2 + 6) + '" fill="none" stroke="rgba(148,163,184,.22)" stroke-width="1" stroke-dasharray="3 5"/>';
    for (var ti = 0; ti < 60; ti++) {
      var ta = (ti / 60) * Math.PI * 2;
      var len = ti % 5 === 0 ? 10 : 5;
      var x1 = (cx + Math.cos(ta) * tickR1).toFixed(1), y1 = (cy + Math.sin(ta) * tickR1).toFixed(1);
      var x2 = (cx + Math.cos(ta) * (tickR1 + len)).toFixed(1), y2 = (cy + Math.sin(ta) * (tickR1 + len)).toFixed(1);
      ticks += '<line x1="' + x1 + '" y1="' + y1 + '" x2="' + x2 + '" y2="' + y2 + '" stroke="rgba(100,116,139,' + (ti % 5 === 0 ? '.42' : '.22') + ')" stroke-width="' + (ti % 5 === 0 ? '1.6' : '1') + '"/>';
    }

    function arcPath(a0, a1, rOut, rIn) {
      if ((a1 - a0) >= Math.PI * 1.999) {
        return 'M' + (cx + rOut) + ',' + cy + ' A' + rOut + ',' + rOut + ' 0 1,0 ' + (cx - rOut) + ',' + cy + ' A' + rOut + ',' + rOut + ' 0 1,0 ' + (cx + rOut) + ',' + cy +
               ' M' + (cx + rIn) + ',' + cy + ' A' + rIn + ',' + rIn + ' 0 1,1 ' + (cx - rIn) + ',' + cy + ' A' + rIn + ',' + rIn + ' 0 1,1 ' + (cx + rIn) + ',' + cy + ' Z';
      }
      var x0 = (cx + Math.cos(a0) * rOut).toFixed(2), y0 = (cy + Math.sin(a0) * rOut).toFixed(2);
      var x1 = (cx + Math.cos(a1) * rOut).toFixed(2), y1 = (cy + Math.sin(a1) * rOut).toFixed(2);
      var ix1 = (cx + Math.cos(a1) * rIn).toFixed(2), iy1 = (cy + Math.sin(a1) * rIn).toFixed(2);
      var ix0 = (cx + Math.cos(a0) * rIn).toFixed(2), iy0 = (cy + Math.sin(a0) * rIn).toFixed(2);
      var lg = (a1 - a0) > Math.PI ? 1 : 0;
      return 'M' + x0 + ',' + y0 + ' A' + rOut + ',' + rOut + ' 0 ' + lg + ',1 ' + x1 + ',' + y1 +
             ' L' + ix1 + ',' + iy1 + ' A' + rIn + ',' + rIn + ' 0 ' + lg + ',0 ' + ix0 + ',' + iy0 + ' Z';
    }

    var slicesHtml = '';
    var nonZero = items.filter(function (s) { return s.value > 0; });
    if (total === 0) {
      slicesHtml = '<circle cx="' + cx + '" cy="' + cy + '" r="' + ((outerR + innerR) / 2) + '" fill="none" stroke="rgba(148,163,184,.25)" stroke-width="' + (outerR - innerR) + '"/>';
    } else {
      var gap = nonZero.length > 1 ? 0.035 : 0;
      var angle = -Math.PI / 2;
      items.forEach(function (s, idx) {
        if (s.value <= 0) return;
        var span = (s.value / total) * Math.PI * 2;
        var a0 = angle + gap / 2;
        var a1 = angle + span - gap / 2;
        if (a1 <= a0) { a0 = angle; a1 = angle + span; }
        angle += span;
        var pct = ((s.value / total) * 100).toFixed(1).replace(/\.0$/, '');
        var rOut = outerR + (idx % 2 === 0 ? 4 : 0); // subtle stepped depth like reference ring
        slicesHtml += '<path class="nh-inq-seg" data-idx="' + idx + '" data-pct="' + pct + '" d="' + arcPath(a0, a1, rOut, innerR) + '" fill="' + s.color + '" fill-rule="evenodd" style="cursor:pointer;transition:transform .22s ease,filter .22s ease;transform-origin:' + cx + 'px ' + cy + 'px;filter:drop-shadow(0 4px 8px rgba(15,23,42,.14))"/>';
      });
    }

    var svg = '<svg viewBox="0 0 320 320" role="img" aria-label="Inquiries status ring chart" style="width:100%;max-width:290px;height:auto;display:block;margin:0 auto">' +
      ticks + slicesHtml +
      '<circle cx="' + cx + '" cy="' + cy + '" r="' + (innerR - 4) + '" fill="var(--card,#ffffff)" stroke="rgba(148,163,184,.22)" stroke-width="1"/>' +
      '<text class="nh-inq-cval" x="' + cx + '" y="' + (cy - 2) + '" text-anchor="middle" style="font:800 30px var(--font);fill:var(--tx,#0f172a)">' + total.toLocaleString() + '</text>' +
      '<text class="nh-inq-clbl" x="' + cx + '" y="' + (cy + 19) + '" text-anchor="middle" style="font:700 11.5px var(--font);fill:var(--mut,#64748b);text-transform:uppercase;letter-spacing:.05em">Total Inquiries</text>' +
      '<text class="nh-inq-csub" x="' + cx + '" y="' + (cy + 36) + '" text-anchor="middle" style="font:600 11px var(--font);fill:var(--mut,#64748b)">Hover % · Click count</text>' +
      '</svg>';

    var legendHtml = '<div class="nh-inq-legend" style="display:flex;flex-direction:column;gap:8px;justify-content:center;min-width:200px;flex:1">' +
      items.map(function (s, idx) {
        var pct = total > 0 ? ((s.value / total) * 100).toFixed(1).replace(/\.0$/, '') : '0';
        return '<button type="button" class="nh-inq-leg-btn" data-idx="' + idx + '" style="display:flex;align-items:center;gap:10px;padding:8px 12px;border-radius:10px;border:1px solid var(--bd);background:var(--bg);color:var(--tx);cursor:pointer;text-align:left;transition:border-color .16s,transform .16s">' +
          '<i style="width:12px;height:12px;border-radius:4px;background:' + s.color + ';flex:none"></i>' +
          '<span style="flex:1;font-size:13px;font-weight:700">' + esc(s.label) + '</span>' +
          '<strong style="font-size:13px">' + s.value.toLocaleString() + '</strong>' +
          '<small style="min-width:42px;text-align:right;color:var(--mut);font-weight:700">' + pct + '%</small>' +
          '</button>';
      }).join('') + '</div>';

    el.innerHTML = '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:20px;position:relative"><div class="tip"></div><div style="flex:0 0 290px;max-width:100%;margin:0 auto">' + svg + '</div>' + legendHtml + '</div>';

    var cVal = $('.nh-inq-cval', el);
    var cLbl = $('.nh-inq-clbl', el);
    var cSub = $('.nh-inq-csub', el);
    var tip = $('.tip', el);
    var wrap = el.firstChild;
    var selectedIdx = null;

    function showDefault() {
      if (selectedIdx !== null && items[selectedIdx]) {
        var s = items[selectedIdx];
        var pct = total > 0 ? ((s.value / total) * 100).toFixed(1).replace(/\.0$/, '') : '0';
        cVal.textContent = s.value.toLocaleString();
        cVal.style.fill = s.color;
        cLbl.textContent = s.label;
        cSub.textContent = pct + '% · Click again for total';
        return;
      }
      cVal.textContent = total.toLocaleString();
      cVal.style.fill = 'var(--tx,#0f172a)';
      cLbl.textContent = 'Total Inquiries';
      cSub.textContent = 'Hover % · Click count';
    }

    function highlightIdx(idx, isHover, evt) {
      var s = items[idx];
      if (!s) return;
      var pct = total > 0 ? ((s.value / total) * 100).toFixed(1).replace(/\.0$/, '') : '0';
      $$('.nh-inq-seg', el).forEach(function (p) {
        var active = Number(p.getAttribute('data-idx')) === idx;
        p.style.transform = active ? 'scale(1.045)' : 'scale(1)';
        p.style.opacity = active ? '1' : '0.78';
      });
      $$('.nh-inq-leg-btn', el).forEach(function (b) {
        var active = Number(b.getAttribute('data-idx')) === idx;
        b.style.borderColor = active ? s.color : 'var(--bd)';
      });
      if (isHover) {
        cVal.textContent = pct + '%';
        cVal.style.fill = s.color;
        cLbl.textContent = s.label;
        cSub.textContent = 'Click to view count';
        if (evt && tip) {
          tip.textContent = s.label + ': ' + pct + '%';
          var br = wrap.getBoundingClientRect();
          tip.style.left = Math.max(8, Math.min(br.width - 150, evt.clientX - br.left - 55)) + 'px';
          tip.style.top = Math.max(4, evt.clientY - br.top - 42) + 'px';
          tip.style.opacity = 1;
        }
      }
    }

    function resetHover() {
      $$('.nh-inq-seg', el).forEach(function (p) {
        var active = selectedIdx !== null && Number(p.getAttribute('data-idx')) === selectedIdx;
        p.style.transform = active ? 'scale(1.045)' : 'scale(1)';
        p.style.opacity = (selectedIdx === null || active) ? '1' : '0.72';
      });
      $$('.nh-inq-leg-btn', el).forEach(function (b) {
        var active = selectedIdx !== null && Number(b.getAttribute('data-idx')) === selectedIdx;
        b.style.borderColor = active ? items[selectedIdx].color : 'var(--bd)';
      });
      if (tip) tip.style.opacity = 0;
      showDefault();
    }

    function toggleSelect(idx) {
      selectedIdx = (selectedIdx === idx) ? null : idx;
      if (tip) tip.style.opacity = 0;
      resetHover();
    }

    $$('.nh-inq-seg', el).forEach(function (p) {
      var idx = Number(p.getAttribute('data-idx'));
      p.addEventListener('mouseenter', function (e) { highlightIdx(idx, true, e); });
      p.addEventListener('mousemove', function (e) { highlightIdx(idx, true, e); });
      p.addEventListener('mouseleave', resetHover);
      p.addEventListener('click', function () { toggleSelect(idx); });
    });

    $$('.nh-inq-leg-btn', el).forEach(function (b) {
      var idx = Number(b.getAttribute('data-idx'));
      b.addEventListener('mouseenter', function () { highlightIdx(idx, true, null); });
      b.addEventListener('mouseleave', resetHover);
      b.addEventListener('click', function () { toggleSelect(idx); });
    });
  };
})();

/* ---- loading spinners on buttons (links that navigate, form submits, ajax saves) ---- */
(function () {
  var cur = null, sel = 'a.btn:not([data-modal]):not([data-del]), a.so, a[href$="/logout"], a[href$="/signout"]';
  function on(b) {
    if (!b || b.classList.contains('is-loading')) return;
    var sp = document.createElement('span'); sp.className = 'nx-spin'; sp.setAttribute('aria-hidden', 'true');
    sp.style.color = getComputedStyle(b).color; b.appendChild(sp);
    b.classList.add('is-loading'); b.setAttribute('aria-busy', 'true');
  }
  function off(b) {
    if (!b) return; b.classList.remove('is-loading'); b.removeAttribute('aria-busy');
    var s = b.querySelector(':scope > .nx-spin'); if (s) s.remove();
  }
  function offAll() { document.querySelectorAll('.is-loading').forEach(off); cur = null; }
  var of = window.fetch;
  if (of) window.fetch = function () {
    var st = cur, p = of.apply(this, arguments);
    if (st && !st.f) { st.f = true; var done = function () { off(st.b); if (cur === st) cur = null; }; p.then(done, done); }
    return p;
  };
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f && f.hasAttribute && f.hasAttribute('data-swal-confirm') && !f.getAttribute('data-swal-ok')) {
      e.preventDefault();
      var title = f.getAttribute('data-swal-confirm') || 'Are you sure?';
      var text = f.getAttribute('data-swal-text') || 'This action cannot be undone.';
      if (window.Swal) {
        Swal.fire({
          icon: 'warning',
          title: title,
          text: text,
          showCancelButton: true,
          confirmButtonText: f.getAttribute('data-swal-btn') || 'Yes, Delete',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#dc2626'
        }).then(function (res) {
          if (res.isConfirmed) {
            f.setAttribute('data-swal-ok', '1');
            f.submit();
          }
        });
      } else {
        f.setAttribute('data-swal-ok', '1');
        f.submit();
      }
      return;
    }
    var b = e.submitter || f.querySelector('[type=submit]');
    if (!b || b.hasAttribute('data-no-spin')) return;
    on(b); var st = cur = { b: b, f: false };
    setTimeout(function () { if (e.defaultPrevented && !st.f) { off(b); if (cur === st) cur = null; } }, 0);
  }, true);
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest(sel);
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
    var h = a.getAttribute('href'); if (!h || h.charAt(0) === '#' || a.target === '_blank' || /^(mailto|tel):/.test(h) || a.hasAttribute('data-no-spin')) return;
    setTimeout(function () { if (!e.defaultPrevented) on(a); }, 0);
  });
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a.so, a[href$="/logout"], a[href$="/signout"]');
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
    var o = document.querySelector('.nx-busy') || document.body.appendChild(Object.assign(document.createElement('div'), { className: 'nx-busy', innerHTML: '<i></i><span></span>' }));
    o.setAttribute('role', 'status'); o.querySelector('span').textContent = ((window.NH && NH.dict && NH.dict['Inatoka…']) || 'Inatoka…'); o.classList.add('on');
  });
  window.addEventListener('pageshow', function () { offAll(); var o = document.querySelector('.nx-busy'); if (o) o.classList.remove('on'); });

  /* ---------- conditional form fields: <div data-dep="kind=hero"> shows only while select[name=kind] has that value ---------- */
  function applyDeps(root) {
    Array.prototype.slice.call((root || document).querySelectorAll('[data-dep]')).forEach(function (el) {
      var p = el.getAttribute('data-dep').split('='), c = el.closest('form') && el.closest('form').querySelector('[name="' + p[0] + '"]');
      if (c) el.style.display = c.value === p[1] ? '' : 'none';
    });
  }
  document.addEventListener('change', function (e) { if (e.target.closest && e.target.closest('form') && e.target.matches('select')) applyDeps(e.target.closest('form')); });
  new MutationObserver(function () { applyDeps(document.getElementById('modal')); }).observe(document.body, { childList: true, subtree: true });
  applyDeps();
})();
