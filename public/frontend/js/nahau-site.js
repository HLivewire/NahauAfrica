/* NahauAfrica public site behaviour (no third-party scripts). */
(function () {
  'use strict';
  var d = document;
  function $(s, c) { return (c || d).querySelector(s); }
  function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }

  /* Analytics: sends to Plausible / GA4 / dataLayer if present, otherwise does nothing. */
  window.nahauTrack = function (name, props) {
    try {
      if (window.plausible) window.plausible(name, { props: props || {} });
      if (window.gtag) window.gtag('event', name, props || {});
      (window.dataLayer = window.dataLayer || []).push(Object.assign({ event: name }, props || {}));
    } catch (e) {}
  };
  d.addEventListener('click', function (e) {
    var t = e.target.closest('[data-nx-track]');
    if (!t) return;
    var p = {};
    if (t.dataset.channel) p.channel = t.dataset.channel;
    if (t.dataset.id) p.listing = t.dataset.id;
    nahauTrack(t.dataset.nxTrack, p);
  });

  /* Text size (16–28px, remembered) */
  var body = $('[data-nx-body]');
  var size = parseInt(store('nx-size'), 10) || 20;
  function applySize() { d.documentElement.style.setProperty('--nx-fs', size + 'px'); }
  if (body) applySize();
  $$('[data-nx-size]').forEach(function (b) {
    b.addEventListener('click', function () {
      size = Math.max(16, Math.min(28, size + parseInt(b.dataset.nxSize, 10)));
      store('nx-size', String(size)); applySize(); nahauTrack('text_size_change', { size: size });
    });
  });

  /* Copy link */
  $$('[data-nx-copy]').forEach(function (b) {
    var label = b.innerHTML, check = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
    b.addEventListener('click', function () {
      var url = b.closest('[data-nx-share]').dataset.url;
      function done() { b.innerHTML = check; b.classList.add('is-copied'); b.setAttribute('title', b.dataset.copied); setTimeout(function () { b.innerHTML = label; b.classList.remove('is-copied'); b.setAttribute('title', b.getAttribute('aria-label')); }, 2500); nahauTrack('share_click', { channel: 'copy' }); }
      if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(url).then(done, fallback); } else { fallback(); }
      function fallback() { var i = d.createElement('input'); i.value = url; d.body.appendChild(i); i.select(); try { d.execCommand('copy'); } catch (e) {} d.body.removeChild(i); done(); }
    });
  });

  /* Completed read: scrolled past 90% of the body */
  var story = $('[data-nx-story]');
  if (story && body) {
    nahauTrack('story_read_start', { section: story.dataset.section, lang: story.dataset.lang });
    var fired = false;
    window.addEventListener('scroll', function () {
      if (fired) return;
      var r = body.getBoundingClientRect();
      if (r.height && (window.innerHeight - r.top) / r.height >= 0.9) { fired = true; nahauTrack('story_read_complete', { section: story.dataset.section }); }
    }, { passive: true });
  }

  /* Toggle buttons (report form, opportunity form) */
  $$('[data-nx-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = $(b.dataset.nxToggle); if (!t) return;
      var open = t.hasAttribute('hidden');
      if (open) t.removeAttribute('hidden'); else t.setAttribute('hidden', '');
      b.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) { var f = t.querySelector('input,select,textarea'); if (f) f.focus(); }
    });
  });
  $$('[data-nx-toggle]').forEach(function (b) { var t = $(b.dataset.nxToggle); if (t && !t.hasAttribute('hidden')) b.setAttribute('aria-expanded', 'true'); });

  /* Report this advert (AJAX, falls back to normal post) */
  $$('form[data-nx-report]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      fetch(f.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(f) })
        .then(function (r) { if (!r.ok) throw 0; f.outerHTML = '<p role="status" style="font-weight:600">' + (d.documentElement.lang === 'sw' ? 'Asante — wahariri wetu watakagua tangazo hili.' : 'Thanks — our editors will review this advert.') + '</p>'; nahauTrack('opportunity_report'); })
        .catch(function () { f.submit(); });
    });
  });

  /* Newsletter (AJAX, falls back to normal post) */
  $$('form[data-nx-newsletter]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      var email = f.querySelector('input[type=email]');
      var err = f.querySelector('[role=alert]');
      if (!email.value || !/^\S+@\S+\.\S+$/.test(email.value)) {
        e.preventDefault(); err.textContent = d.documentElement.lang === 'sw' ? 'Tafadhali weka barua pepe kama name@example.com' : 'Please enter an email address like name@example.com'; email.focus(); return;
      }
      e.preventDefault();
      fetch(f.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(f) })
        .then(function (r) {
          return r.json().catch(function () { return {}; }).then(function (data) {
            if (!r.ok) {
              var msg = (data && data.message) ? data.message : (d.documentElement.lang === 'sw' ? 'Tafadhali weka barua pepe sahihi.' : 'Please enter a valid permanent email address.');
              err.textContent = msg;
              return;
            }
            if (data && data.already_subscribed) {
              err.textContent = data.message || (d.documentElement.lang === 'sw'
                ? 'Barua pepe hii tayari imesajiliwa kupokea hadithi za Nahau Africa.'
                : 'This email address is already registered and subscribed to Nahau Africa stories.');
              email.focus();
              return;
            }
            var h = d.documentElement.lang === 'sw'
              ? 'Fungua Gmail yako kuthibitisha!'
              : 'Check your Gmail inbox to confirm!';
            var p = d.documentElement.lang === 'sw'
              ? 'Tumekutumia kiungo cha uthibitisho kwenye barua pepe yako. Tafadhali fungua Gmail yako na ubofye kiungo hicho ili kukamilisha usajili wako.'
              : 'We have sent a confirmation link to your email address. Please open your Gmail inbox and click the confirmation link to activate your subscription.';
            f.outerHTML = '<div role="status" style="max-width:560px;margin:0 auto"><h2 style="margin-bottom:10px">' + h + '</h2><p style="margin:0;opacity:.95">' + p + '</p></div>';
          });
        })
        .catch(function () { f.submit(); });
    });
  });

  /* Section filters + search without a full reload (URL updates, back button works) */
  var listing = $('[data-nx-listing]');
  function loadList(url, push) {
    var target = $('#nx-results');
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Nahau-Fragment': '1' } })
      .then(function (r) { return r.text(); })
      .then(function (html) { target.innerHTML = html; if (push) history.pushState({ nx: 1 }, '', url); })
      .catch(function () { location.href = url; });
  }
  if (listing) {
    var chips = $('.nx-toolbar .nx-chips');
    d.addEventListener('click', function (e) {
      var a = e.target.closest('.nx-toolbar .nx-chip, #nx-results .pagination a, #nx-results .maan-pagination a');
      if (!a || !a.href) return;
      e.preventDefault();
      loadList(a.href, true);
      if (a.classList.contains('nx-chip')) { $$('.nx-toolbar .nx-chip').forEach(function (c) { c.classList.remove('is-on'); c.setAttribute('aria-pressed', 'false'); }); a.classList.add('is-on'); a.setAttribute('aria-pressed', 'true'); }
    });
    var form = $('[data-nx-filter]');
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var params = new URLSearchParams(new FormData(form));
      var url = form.action + '?' + params.toString();
      loadList(url, true);
    });
    window.addEventListener('popstate', function () { loadList(location.href, false); });
  }
  var opps = $('[data-nx-opps]');
  if (opps) {
    d.addEventListener('click', function (e) {
      var a = e.target.closest('[data-nx-opps] .nx-chips .nx-chip');
      if (!a) return; e.preventDefault();
      fetch(a.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.text(); })
        .then(function (html) { $('#nx-opp-results').innerHTML = html; history.pushState({}, '', a.href); $$('[data-nx-opps] .nx-chips .nx-chip').forEach(function (c) { c.classList.remove('is-on'); c.setAttribute('aria-pressed', 'false'); }); a.classList.add('is-on'); a.setAttribute('aria-pressed', 'true'); })
        .catch(function () { location.href = a.href; });
    });
  }

  /* Heroes in focus: rotate every 6s; stops on reduced motion, hidden tab, hover/focus, or any manual control */
  var spot = $('[data-nx-spotlight]');
  if (spot) {
    var slides = $$('.nx-spot-slide', spot), jumps = $$('[data-nx-jump]', spot);
    var pauseBtn = $('[data-nx-pause]', spot), live = $('[data-nx-slides]', spot);
    var i = 0, timer = null, userStopped = false, inside = false;
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var ms = parseInt(spot.dataset.interval, 10) || 6000;
    function show(n) {
      i = (n + slides.length) % slides.length;
      slides.forEach(function (s, k) { if (k === i) s.removeAttribute('hidden'); else s.setAttribute('hidden', ''); });
      jumps.forEach(function (j, k) { j.classList.toggle('is-on', k === i); });
    }
    function running() { return !userStopped && !reduce && !inside && !d.hidden; }
    function tick() { stop(); if (running()) timer = setTimeout(function () { show(i + 1); tick(); }, ms); }
    function stop() { if (timer) { clearTimeout(timer); timer = null; } }
    function manual() { userStopped = true; stop(); pauseBtn.textContent = lang('Play'); pauseBtn.setAttribute('aria-pressed', 'true'); live.setAttribute('aria-live', 'polite'); }
    function lang(w) { var sw = d.documentElement.lang === 'sw'; return ({ Pause: sw ? 'Simamisha' : 'Pause', Play: sw ? 'Cheza' : 'Play' })[w]; }
    $('[data-nx-prev]', spot).addEventListener('click', function () { manual(); show(i - 1); });
    $('[data-nx-next]', spot).addEventListener('click', function () { manual(); show(i + 1); });
    jumps.forEach(function (j, k) { j.addEventListener('click', function () { manual(); show(k); }); });
    pauseBtn.addEventListener('click', function () {
      if (userStopped) { userStopped = false; pauseBtn.textContent = lang('Pause'); pauseBtn.setAttribute('aria-pressed', 'false'); live.removeAttribute('aria-live'); tick(); } else { manual(); }
    });
    spot.addEventListener('mouseenter', function () { inside = true; stop(); });
    spot.addEventListener('mouseleave', function () { inside = false; tick(); });
    spot.addEventListener('focusin', function () { inside = true; stop(); });
    spot.addEventListener('focusout', function () { inside = false; tick(); });
    d.addEventListener('visibilitychange', function () { if (d.hidden) stop(); else tick(); });
    if (reduce) { pauseBtn.textContent = lang('Play'); pauseBtn.setAttribute('aria-pressed', 'true'); }
    tick();
  }

  /* Search analytics */
  var sc = $('[data-nx-search-count]');
  if (sc) nahauTrack('search', { term: sc.dataset.term, results: sc.dataset.nxSearchCount });
  $$('form[data-nx-submit]').forEach(function (f) { f.addEventListener('submit', function () { nahauTrack(f.dataset.nxSubmit); }); });
})();

/* Language dropdown */
(function () {
    document.querySelectorAll('[data-nx-lang]').forEach(function (box) {
        var btn = box.querySelector('.nx-lang-btn'), list = box.querySelector('.nx-lang-list');
        if (!btn || !list) return;
        function set(open) { list.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
        btn.addEventListener('click', function (e) { e.stopPropagation(); set(list.hidden); });
        document.addEventListener('click', function (e) { if (!box.contains(e.target)) set(false); });
        box.addEventListener('keydown', function (e) { if (e.key === 'Escape') { set(false); btn.focus(); } });
    });
})();

/* PWA Download / Install pill lifecycle & interaction */
(function () {
    var pwaBoxes = document.querySelectorAll('[data-nx-pwa]');
    if (!pwaBoxes.length) return;

    if (window.location.search && window.location.search.indexOf('pwa_reset=1') !== -1) {
        try {
            localStorage.removeItem('pwa_installed');
            document.cookie = "pwa_installed=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; SameSite=Lax";
        } catch(e){}
        document.documentElement.classList.remove('pwa-installed');
        if (document.body) document.body.classList.remove('pwa-installed');
        pwaBoxes.forEach(function (box) {
            box.classList.remove('is-hidden', 'pwa-installed');
            box.style.removeProperty('display');
            box.removeAttribute('hidden');
        });
    }

    // Check if the user already installed the app or is running standalone
    function isInstalled() {
        var ua = window.navigator.userAgent || '';
        var isIosDevice = /iPhone|iPad|iPod/i.test(ua) || (window.navigator.platform === 'MacIntel' && (window.navigator.maxTouchPoints || 0) > 1);
        var isStandalone = window.matchMedia('(display-mode: standalone)').matches ||
                           window.navigator.standalone === true ||
                           (window.location.search && window.location.search.indexOf('source=pwa') !== -1) ||
                           (document.referrer && document.referrer.includes('android-app://'));
        if (isStandalone) return true;
        if (isIosDevice) return false;
        return document.cookie.indexOf('pwa_installed=1') !== -1 ||
               localStorage.getItem('pwa_installed') === 'true';
    }

    function hidePwaButton() {
        try {
            document.cookie = "pwa_installed=1; path=/; max-age=31536000; SameSite=Lax";
        } catch(e){}
        document.documentElement.classList.add('pwa-installed');
        if (document.body) document.body.classList.add('pwa-installed');
        pwaBoxes.forEach(function (box) {
            box.classList.add('is-hidden');
            box.style.setProperty('display', 'none', 'important');
            box.setAttribute('hidden', '');
        });
    }

    // Immediately hide if already installed
    if (isInstalled()) {
        hidePwaButton();
        return;
    }

    // Register Service Worker for PWA compliance
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }

    var deferredPrompt = null;
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        window.deferredPwaPrompt = e;
        if (!isInstalled()) {
            pwaBoxes.forEach(function (box) {
                box.style.display = '';
                box.removeAttribute('hidden');
            });
        }
    });

    window.addEventListener('appinstalled', function () {
        localStorage.setItem('pwa_installed', 'true');
        deferredPrompt = null;
        window.deferredPwaPrompt = null;
        hidePwaButton();
    });

    pwaBoxes.forEach(function (box) {
        var btn = box.querySelector('#nxPwaBtn'), pop = box.querySelector('#nxPwaPopover');
        var closeBtn = box.querySelector('#nxPwaClose');
        var actionBtn = box.querySelector('#nxPwaInstallAction');
        if (!btn) return;

        function togglePop(open) {
            if (!pop) return;
            if (open) {
                pop.removeAttribute('hidden');
                btn.classList.add('is-active');
            } else {
                pop.setAttribute('hidden', '');
                btn.classList.remove('is-active');
            }
        }

        function showPwaToast(msg) {
            var old = document.getElementById('nxPwaToast');
            if (old) old.remove();
            var t = document.createElement('div');
            t.id = 'nxPwaToast';
            t.setAttribute('role', 'status');
            t.textContent = msg;
            t.style.cssText = 'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#111827;color:#fff;padding:11px 18px;border-radius:999px;font:600 13px/1.35 system-ui,sans-serif;box-shadow:0 10px 28px rgba(0,0,0,.28);z-index:10060;max-width:calc(100vw - 32px);text-align:center;transition:opacity .3s ease;';
            document.body.appendChild(t);
            setTimeout(function () { t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 320); }, 3600);
        }

        function detectIosEnv() {
            var ua = window.navigator.userAgent || '';
            var platform = window.navigator.platform || '';
            var isIos = /iPhone|iPad|iPod/i.test(ua) || (platform === 'MacIntel' && (window.navigator.maxTouchPoints || 0) > 1);
            var isInApp = /FBAN|FBAV|Instagram|WhatsApp|Line|Twitter|Snapchat|LinkedInApp/i.test(ua);
            var isIosChrome = isIos && /CriOS/i.test(ua);
            var isIosFirefox = isIos && /FxiOS/i.test(ua);
            var isIosEdge = isIos && /EdgiOS/i.test(ua);
            var isIosSafari = isIos && !isInApp && !isIosChrome && !isIosFirefox && !isIosEdge;
            return {
                isIos: isIos,
                isInApp: isInApp,
                isIosChrome: isIosChrome,
                isIosFirefox: isIosFirefox,
                isIosEdge: isIosEdge,
                isIosSafari: isIosSafari
            };
        }

        function openIosInstallSheet(env) {
            var existing = document.getElementById('nxIosPwaSheet');
            if (existing) existing.remove();

            var shareSvg = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#007AFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;margin:0 3px"><path d="M12 3v12"/><path d="m8 7 4-4 4 4"/><path d="M4 12v7a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7"/></svg>';
            var addSvg = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#111827" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;margin:0 3px"><rect x="3" y="3" width="18" height="18" rx="4"/><path d="M12 8v8M8 12h8"/></svg>';

            var step1Html = '';
            var extraBtnHtml = '';
            if (env.isInApp) {
                step1Html = 'Tap <strong>•••</strong> or the <strong>Safari icon</strong> at the bottom/top of this screen and choose <strong>Open in Safari</strong> first.';
                extraBtnHtml = '<button type="button" id="nxIosCopyLink" style="width:100%;margin-top:8px;padding:12px 16px;border-radius:12px;border:1.5px solid #E5E7EB;background:#F9FAFB;color:#111827;font:700 14px/1.2 system-ui,-apple-system,sans-serif;cursor:pointer">Copy Link to Open in Safari</button>';
            } else if (env.isIosChrome || env.isIosEdge || env.isIosFirefox) {
                step1Html = 'Tap the <strong>Share</strong> icon ' + shareSvg + ' in the top-right address bar (or open this page in <strong>Safari</strong>).';
            } else {
                step1Html = 'Tap the <strong>Share</strong> button ' + shareSvg + ' at the bottom of Safari.';
            }

            var sheet = document.createElement('div');
            sheet.id = 'nxIosPwaSheet';
            sheet.setAttribute('role', 'dialog');
            sheet.setAttribute('aria-modal', 'true');
            sheet.setAttribute('aria-label', 'Install Nahau Africa on iPhone or iPad');
            sheet.style.cssText = 'position:fixed;inset:0;z-index:100500;background:rgba(15,23,42,.55);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px);display:flex;align-items:flex-end;justify-content:center;padding:16px 12px calc(16px + env(safe-area-inset-bottom, 0px));animation:nxIosFade .2s ease;';
            sheet.innerHTML =
                '<style>@keyframes nxIosFade{from{opacity:0}to{opacity:1}}@keyframes nxIosUp{from{transform:translateY(28px);opacity:0}to{transform:none;opacity:1}}</style>' +
                '<div id="nxIosPwaCard" style="width:100%;max-width:440px;background:#ffffff;border-radius:20px;padding:20px 20px 18px;box-shadow:0 24px 60px rgba(0,0,0,.28);color:#111827;font-family:\'DM Sans\',system-ui,-apple-system,sans-serif;animation:nxIosUp .26s cubic-bezier(.16,1,.3,1);position:relative;">' +
                    '<button type="button" id="nxIosSheetClose" aria-label="Close" style="position:absolute;top:14px;right:14px;width:32px;height:32px;border-radius:50%;border:0;background:#F3F4F6;color:#374151;font-size:20px;line-height:1;cursor:pointer;display:grid;place-items:center">&times;</button>' +
                    '<div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;padding-right:34px">' +
                        '<img src="/frontend/img/pwa/apple-touch-icon-180.png?v=7" alt="Nahau Africa" width="52" height="52" style="border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,.12);flex-shrink:0">' +
                        '<div>' +
                            '<div style="font-size:17px;font-weight:800;color:#111827;line-height:1.2">Install Nahau Africa</div>' +
                            '<div style="font-size:12.5px;color:#6B7280;margin-top:2px">Add to your iPhone / iPad Home Screen</div>' +
                        '</div>' +
                    '</div>' +
                    '<ol style="list-style:none;margin:0 0 16px;padding:0;display:flex;flex-direction:column;gap:10px;font-size:14px;line-height:1.45;color:#1F2937">' +
                        '<li style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;background:#F9FAFB;border:1px solid #EEF2F7;border-radius:12px">' +
                            '<span style="width:24px;height:24px;border-radius:50%;background:#E60000;color:#fff;font-size:12px;font-weight:800;display:grid;place-items:center;flex-shrink:0">1</span>' +
                            '<span>' + step1Html + '</span>' +
                        '</li>' +
                        '<li style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;background:#F9FAFB;border:1px solid #EEF2F7;border-radius:12px">' +
                            '<span style="width:24px;height:24px;border-radius:50%;background:#E60000;color:#fff;font-size:12px;font-weight:800;display:grid;place-items:center;flex-shrink:0">2</span>' +
                            '<span>Scroll down and tap <strong>Add to Home Screen</strong> ' + addSvg + '.</span>' +
                        '</li>' +
                        '<li style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;background:#F9FAFB;border:1px solid #EEF2F7;border-radius:12px">' +
                            '<span style="width:24px;height:24px;border-radius:50%;background:#E60000;color:#fff;font-size:12px;font-weight:800;display:grid;place-items:center;flex-shrink:0">3</span>' +
                            '<span>Tap <strong>Add</strong> in the top-right corner. Nahau Africa will open full-screen like a native app!</span>' +
                        '</li>' +
                    '</ol>' +
                    '<button type="button" id="nxIosSheetDone" style="width:100%;padding:13px 16px;border-radius:12px;border:0;background:#E60000;color:#ffffff;font:700 15px/1.2 system-ui,-apple-system,sans-serif;cursor:pointer">Got it</button>' +
                    extraBtnHtml +
                '</div>';

            document.body.appendChild(sheet);

            function closeSheet() {
                if (sheet && sheet.parentNode) sheet.parentNode.removeChild(sheet);
            }
            sheet.addEventListener('click', function (ev) {
                if (ev.target === sheet) closeSheet();
            });
            var xBtn = sheet.querySelector('#nxIosSheetClose');
            var okBtn = sheet.querySelector('#nxIosSheetDone');
            var cpBtn = sheet.querySelector('#nxIosCopyLink');
            if (xBtn) xBtn.addEventListener('click', closeSheet);
            if (okBtn) okBtn.addEventListener('click', closeSheet);
            if (cpBtn) {
                cpBtn.addEventListener('click', function () {
                    var url = window.location.origin + '/';
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(url).then(function () {
                            cpBtn.textContent = 'Link Copied — Paste in Safari!';
                        });
                    } else {
                        var tmp = document.createElement('input');
                        tmp.value = url;
                        document.body.appendChild(tmp);
                        tmp.select();
                        try { document.execCommand('copy'); cpBtn.textContent = 'Link Copied — Paste in Safari!'; } catch (e) {}
                        document.body.removeChild(tmp);
                    }
                });
            }
        }

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var iosEnv = detectIosEnv();
            if (deferredPrompt) {
                togglePop(false);
                if (typeof window.nhCloseMobileMenu === 'function') window.nhCloseMobileMenu();
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then(function (choiceResult) {
                    if (choiceResult.outcome === 'accepted') {
                        localStorage.setItem('pwa_installed', 'true');
                        try {
                            document.cookie = "pwa_installed=1; path=/; max-age=31536000; SameSite=Lax";
                        } catch(err){}
                        hidePwaButton();
                    }
                    deferredPrompt = null;
                });
            } else if (iosEnv.isIos) {
                togglePop(false);
                if (typeof window.nhCloseMobileMenu === 'function') window.nhCloseMobileMenu();
                openIosInstallSheet(iosEnv);
            } else {
                if (pop) togglePop(pop.hasAttribute('hidden'));
            }
        });

        if (closeBtn && pop) {
            closeBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                togglePop(false);
            });
        }

        if (actionBtn) {
            actionBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                togglePop(false);
                if (typeof window.nhCloseMobileMenu === 'function') window.nhCloseMobileMenu();

                if (deferredPrompt) {
                    deferredPrompt.prompt();
                    deferredPrompt.userChoice.then(function (choiceResult) {
                        if (choiceResult.outcome === 'accepted') {
                            localStorage.setItem('pwa_installed', 'true');
                            try {
                                document.cookie = "pwa_installed=1; path=/; max-age=31536000; SameSite=Lax";
                            } catch(err){}
                            hidePwaButton();
                        }
                        deferredPrompt = null;
                    });
                } else {
                    var iosEnv = detectIosEnv();
                    if (iosEnv.isIos) {
                        openIosInstallSheet(iosEnv);
                    } else {
                        showPwaToast('Open your browser menu (⋮) and choose "Install app" or "Add to Home screen".');
                    }
                }
            });
        }

        document.addEventListener('click', function (e) {
            if (pop && !box.contains(e.target)) togglePop(false);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && pop) togglePop(false);
        });
    });
})();

/* Favourite heart on book covers (login required) */
(function () {
    var meta = function (n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.content : ''; };
    function openLogin() {
        var opener = Array.prototype.slice.call(document.querySelectorAll('[data-nahau-open="drawer"]')).filter(function (e) { return e.offsetParent !== null; })[0] || document.querySelector('[data-nahau-open="drawer"]');
        if (opener) opener.click();
    }
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-nx-fav]');
        if (!b) return;
        e.preventDefault(); e.stopPropagation();
        if (meta('nahau-auth') !== '1') { openLogin(); return; }
        if (b.disabled) return;
        b.disabled = true;
        fetch(b.getAttribute('data-url'), { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': meta('csrf-token') } })
            .then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }); })
            .then(function (x) {
                if (x.s === 401) { openLogin(); return; }
                var on = !!x.j.favorite;
                b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false');
                if (window.nahauTrack) window.nahauTrack(on ? 'favorite_add' : 'favorite_remove', { id: b.getAttribute('data-nx-fav') });
            })
            .catch(function () {})
            .then(function () { b.disabled = false; });
    });
})();

/* Read later (reading list) */
(function () {
    var meta = function (n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.content : ''; };
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-nx-later]'); if (!b) return;
        e.preventDefault(); if (b.disabled) return; b.disabled = true;
        fetch(b.getAttribute('data-url'), { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': meta('csrf-token') }, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (x) {
                if (x.j && x.j.login) { window.location.href = '/signin'; return; }
                if (!x.ok) return;
                var on = !!x.j.later; b.textContent = b.getAttribute(on ? 'data-on' : 'data-off'); b.setAttribute('aria-pressed', on ? 'true' : 'false');
            })
            .catch(function () {})
            .then(function () { b.disabled = false; });
    });
})();

/* Meet the voices: auto-scrolling carousel with left/right arrows (pauses on hover/focus/touch, honours reduced motion) */
(function () {
  var root = document.querySelector('[data-nx-carousel]');
  if (!root) return;
  var track = root.querySelector('.nx-car-track');
  var arrows = root.querySelectorAll('[data-car]');
  var interval = parseInt(root.getAttribute('data-interval'), 10) || 3600;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var timer = null, hovering = false, visible = true;

  function overflow() { return track.scrollWidth - track.clientWidth > 4; }
  function step() { var it = track.querySelector('.nx-car-item'); return it ? it.getBoundingClientRect().width + (parseFloat(getComputedStyle(track).columnGap) || 24) : 300; }
  function go(dir) {
    var max = track.scrollWidth - track.clientWidth;
    if (dir > 0 && track.scrollLeft >= max - 4) { track.scrollTo({ left: 0 }); return; }
    if (dir < 0 && track.scrollLeft <= 4) { track.scrollTo({ left: max }); return; }
    track.scrollBy({ left: dir * step() });
  }
  function stop() { if (timer) { clearInterval(timer); timer = null; } }
  function start() { stop(); if (reduce || hovering || !visible || !overflow()) return; timer = setInterval(function () { go(1); }, interval); }
  function layout() {
    var fits = !overflow();
    root.classList.toggle('is-static', fits);
    arrows.forEach(function (a) { a.hidden = fits; });
    start();
  }
  arrows.forEach(function (a) { a.addEventListener('click', function () { go(a.getAttribute('data-car') === 'prev' ? -1 : 1); start(); }); });
  ['mouseenter', 'focusin', 'touchstart', 'pointerdown'].forEach(function (ev) { root.addEventListener(ev, function () { hovering = true; stop(); }, { passive: true }); });
  ['mouseleave', 'focusout'].forEach(function (ev) { root.addEventListener(ev, function () { hovering = false; start(); }); });
  root.addEventListener('touchend', function () { setTimeout(function () { hovering = false; start(); }, 4000); }, { passive: true });
  if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { visible = en[0].isIntersecting; start(); }, { threshold: 0.2 }).observe(root);
  document.addEventListener('visibilitychange', function () { if (document.hidden) stop(); else start(); });
  window.addEventListener('resize', layout);
  layout();
})();

/* African Heroes carousel: panels slide from one hero to the next; locks immediately on Read More click */
(function () {
  var root = document.querySelector('[data-nx-herocar]');
  if (!root) return;
  var slides = Array.prototype.slice.call(root.querySelectorAll('.nx-xs'));
  var every = parseInt(root.getAttribute('data-interval'), 10) || 6500;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var i = 0, timer = null, visible = true, locked = false;

  function show(n) {
    if (locked || slides.length < 2) return;
    n = (n + slides.length) % slides.length;
    if (n === i) return;
    slides.forEach(function (s) { s.classList.remove('is-prev'); });
    var old = slides[i];
    var next = slides[n];
    // Restart Ken Burns cleanly from 0% on the incoming slide every cycle
    var nextImg = next.querySelector('.nx-xs-photo img');
    if (nextImg) {
      nextImg.style.animation = 'none';
      void nextImg.offsetWidth;
      nextImg.style.animation = '';
    }
    old.classList.remove('is-active'); old.classList.add('is-prev'); old.setAttribute('aria-hidden', 'true');
    var a = old.querySelector('a'); if (a) a.tabIndex = -1;
    i = n;
    next.classList.add('is-active'); next.removeAttribute('aria-hidden');
    a = next.querySelector('a'); if (a) a.removeAttribute('tabindex');
    setTimeout(function () { old.classList.remove('is-prev'); }, 1250);
  }
  function stop() { if (timer) { clearInterval(timer); timer = null; } }
  function start() { stop(); if (locked || slides.length < 2 || reduce || !visible || document.hidden) return; timer = setInterval(function () { show(i + 1); }, every); }

  var pv = root.querySelector('.nx-xs-prev'), nx = root.querySelector('.nx-xs-next');
  if (pv) pv.addEventListener('click', function () { if (locked) return; show(i - 1); start(); });
  if (nx) nx.addEventListener('click', function () { if (locked) return; show(i + 1); start(); });

  // Clicking "Read more" / "Read the book": immediately freeze carousel, spin loader in button, then redirect
  root.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('a.nx-xs-btn');
    if (!btn || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
    var url = btn.getAttribute('href');
    if (!url || url.charAt(0) === '#') return;
    e.preventDefault();
    if (btn.classList.contains('is-xs-loading')) return;
    locked = true;
    stop();
    root.classList.add('is-navigating');
    btn.classList.add('is-xs-loading');
    btn.setAttribute('aria-busy', 'true');
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        setTimeout(function () {
          window.location.href = url;
        }, 140);
      });
    });
  });

  if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { visible = en[0].isIntersecting; start(); }, { threshold: 0.25 }).observe(root);
  document.addEventListener('visibilitychange', start);
  window.addEventListener('pageshow', function () {
    locked = false;
    root.classList.remove('is-navigating');
    root.querySelectorAll('a.nx-xs-btn.is-xs-loading').forEach(function (b) {
      b.classList.remove('is-xs-loading');
      b.removeAttribute('aria-busy');
    });
    start();
  });
  start();
})();

/* ---- loading spinners on buttons (links that navigate, form submits, ajax saves) ---- */
(function () {
  var cur = null, sel = 'a.nx-btn, a.nx-xs-btn, a.nx-btn--sm, a.nx-wt-btn-start, [data-nx-spin], a[href$="/logout"], a[href$="/signout"], .nahau-logout, [data-nx-logout]';
  function on(b) {
    if (!b || b.classList.contains('is-loading')) return;
    var sp = document.createElement('span');
    sp.className = 'nx-spin';
    sp.setAttribute('aria-hidden', 'true');
    b.appendChild(sp);
    b.classList.add('is-loading');
    b.setAttribute('aria-busy', 'true');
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
    var f = e.target, b = e.submitter || f.querySelector('[type=submit]');
    if (!b || b.hasAttribute('data-no-spin') || b.classList.contains('nahau-login-btn') || b.querySelector('.nahau-spin')) return;
    on(b); var st = cur = { b: b, f: false };
    setTimeout(function () { if (e.defaultPrevented && !st.f) { off(b); if (cur === st) cur = null; } }, 0);
  }, true);
  document.addEventListener('click', function (e) {
    var a = e.target.closest && (e.target.closest(sel) || e.target.closest('a, button'));
    if (!a) return;
    var txt = (a.textContent || '').trim().toLowerCase();
    var isReadBtn = txt.includes('read more') || txt.includes('start reading') || txt.includes('read the book') || a.classList.contains('nx-wt-btn-start');
    if (!isReadBtn && !a.matches(sel)) return;
    if (a.classList.contains('nx-xs-btn') || a.id === 'nhReaderLogoutLink') return;
    if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
    var h = a.getAttribute('href'); 
    if (!h || h.charAt(0) === '#' || a.target === '_blank' || /^(mailto|tel):/.test(h) || a.hasAttribute('data-no-spin')) return;
    if (a.hasAttribute('data-auth') && a.getAttribute('data-auth') === '0') {
      if (typeof window.openNahauAuthModal === 'function') {
        e.preventDefault();
        window.openNahauAuthModal('login', h);
      }
      return;
    }
    on(a);
  });
  /* signing out: dim the page and say what is happening until the server answers */
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href$="/logout"], a[href$="/signout"], [data-nx-logout]');
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
    var o = document.querySelector('.nx-busy') || document.body.appendChild(Object.assign(document.createElement('div'), { className: 'nx-busy', innerHTML: '<i></i><span></span>' }));
    o.setAttribute('role', 'status'); o.querySelector('span').textContent = a.getAttribute('data-busy') || 'Signing out…'; o.classList.add('on');
  });
  window.addEventListener('pageshow', function () { offAll(); var o = document.querySelector('.nx-busy'); if (o) o.classList.remove('on'); });
})();

/* mark the header link of the page (or section) the reader is on */
(function () {
  var path = location.pathname.replace(/\/+$/, '') || '/', best = null, bestLen = 0;
  document.querySelectorAll('.maan-main-manu li > a[href]').forEach(function (a) {
    var u; try { u = new URL(a.href, location.origin); } catch (e) { return; }
    if (u.origin !== location.origin) return;
    var h = u.pathname.replace(/\/+$/, '') || '/';
    if (h === '/' || /^\/(sw|en)$/.test(h)) return;                       // Home has no menu entry
    if ((path === h || path.indexOf(h + '/') === 0) && h.length > bestLen) { best = a; bestLen = h.length; }
  });
  if (best) { best.classList.add('nx-on'); best.setAttribute('aria-current', 'page'); }
})();

/* Mobile Navigation Drawer Controller */
(function () {
  function getElements() {
    return {
      btn: document.getElementById('nhMobileMenuBtn') || document.querySelector('.manu-btn, .nh-menu-btn'),
      drawer: document.getElementById('nhMobileDrawer') || document.querySelector('.maan-main-manu'),
      overlay: document.getElementById('nhMenuOverlay') || document.querySelector('.maan-menu-overlay, .maan-manu-bar .overlay'),
      closeBtn: document.getElementById('nhCloseBtn') || document.querySelector('.close-btn')
    };
  }

  function openMenu() {
    var el = getElements();
    if (el.drawer) {
      el.drawer.classList.add('is-open', 'active');
      el.drawer.setAttribute('aria-hidden', 'false');
    }
    if (el.btn) {
      el.btn.classList.add('active', 'open');
      el.btn.setAttribute('aria-expanded', 'true');
    }
    if (el.overlay) {
      el.overlay.classList.add('is-open', 'active');
      el.overlay.setAttribute('aria-hidden', 'false');
    }
    document.body.classList.add('nh-menu-lock', 'nav_activee');
  }

  function closeMenu() {
    var el = getElements();
    if (el.drawer) {
      el.drawer.classList.remove('is-open', 'active');
      if (window.innerWidth < 992) {
        el.drawer.setAttribute('aria-hidden', 'true');
      } else {
        el.drawer.removeAttribute('aria-hidden');
      }
    }
    if (el.btn) {
      el.btn.classList.remove('active', 'open');
      el.btn.setAttribute('aria-expanded', 'false');
    }
    if (el.overlay) {
      el.overlay.classList.remove('is-open', 'active');
      el.overlay.setAttribute('aria-hidden', 'true');
    }
    document.body.classList.remove('nh-menu-lock', 'nav_activee');
  }

  function toggleMenu() {
    var el = getElements();
    var isOpen = (el.drawer && (el.drawer.classList.contains('is-open') || el.drawer.classList.contains('active'))) ||
                 (el.btn && (el.btn.classList.contains('active') || el.btn.classList.contains('open'))) ||
                 document.body.classList.contains('nav_activee') ||
                 document.body.classList.contains('nh-menu-lock');
    if (isOpen) {
      closeMenu();
    } else {
      openMenu();
    }
  }

  // Bind delegated events to document for maximum reliability (capture phase)
  document.addEventListener('click', function (e) {
    // 1. Menu hamburger button clicked
    var btn = e.target.closest && e.target.closest('#nhMobileMenuBtn, .manu-btn, .nh-menu-btn');
    if (btn) {
      e.preventDefault();
      e.stopPropagation();
      toggleMenu();
      return;
    }

    // 2. Close button clicked
    var close = e.target.closest && e.target.closest('#nhCloseBtn, .close-btn');
    if (close) {
      e.preventDefault();
      e.stopPropagation();
      closeMenu();
      return;
    }

    // 3. Overlay backdrop clicked
    var overlay = e.target.closest && e.target.closest('#nhMenuOverlay, .maan-menu-overlay, .maan-manu-bar .overlay, .news10-overlay');
    if (overlay) {
      e.preventDefault();
      e.stopPropagation();
      closeMenu();
      return;
    }

    // 4. Any navigation link clicked on mobile
    var link = e.target.closest && e.target.closest('.maan-main-manu ul li a, .nh-drawer-auth-links a');
    if (link && window.innerWidth < 992) {
      closeMenu();
    }
  }, true);

  // Keyboard accessibility
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeMenu();
  });

  // Auto-close on viewport resize to desktop
  window.addEventListener('resize', function () {
    if (window.innerWidth >= 992) {
      closeMenu();
      var el = getElements();
      if (el.drawer) el.drawer.removeAttribute('aria-hidden');
    }
  });

  // Expose helpers globally
  window.nhOpenMobileMenu = openMenu;
  window.nhCloseMobileMenu = closeMenu;
  window.nhToggleMobileMenu = toggleMenu;
})();



/* ---- Story card click loading state (dimmed opacity + centered spinning loader) ---- */
(function() {
  function clearCardLoading() {
    document.querySelectorAll('.is-card-loading').forEach(function (el) {
      el.classList.remove('is-card-loading');
    });
    document.querySelectorAll('.nx-card-spinner-overlay').forEach(function (ov) {
      ov.remove();
    });
    document.querySelectorAll('.nahau-google.is-loading, .nh-auth-google-btn.is-loading, .nx-btn-edit-profile.is-loading').forEach(function (el) {
      el.classList.remove('is-loading');
    });
  }

  window.nhClearCardLoading = clearCardLoading;

  window.nhTriggerCardLoading = function(card, url) {
    if (!card) return;
    card.classList.add('is-card-loading');
    if (!card.querySelector('.nx-card-spinner-overlay')) {
      var ov = document.createElement('div');
      ov.className = 'nx-card-spinner-overlay';
      ov.innerHTML = '<span class="nx-card-spinner" aria-hidden="true"></span>';
      card.appendChild(ov);
    }
    if (url) {
      setTimeout(function() { window.location.href = url; }, 35);
    }
  };

  // Clear stuck card spinners whenever returning via Browser Back (bfcache) or tab restore
  window.addEventListener('pageshow', clearCardLoading);
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') clearCardLoading();
  });

  document.addEventListener('click', function(e) {
    // Skip if clicking internal action buttons (favourite heart, author profile, share dots, etc.)
    if (e.target.closest('button, .nx-heart, .nx-fc-author-row a, .nx-fc-dots, .nx-share-btn, input, textarea')) return;

    var card = e.target.closest && e.target.closest('.nx-fiction-card, .nx-card');
    if (!card || card.classList.contains('is-card-loading')) return;

    var link = card.querySelector('a.nx-fc-title, a.nx-fc-card-link, a.nx-stretch, a.nx-fc-cover');
    var dest = link ? link.getAttribute('href') : null;
    if (!dest || dest.charAt(0) === '#' || dest.indexOf('javascript:') === 0) return;

    window.nhTriggerCardLoading(card, dest);
  });
})();

/* ---- Bento / Asymmetric Masonry Grid Packer + "+20 More" Paginated Loader ---- */
(function () {
  var ROW_UNIT = 8;
  var ROW_GAP = 22;
  var rafId = null;
  var ro = null;

  function packGrid(grid) {
    if (!grid) return;
    var items = grid.querySelectorAll(':scope > .nx-bento-item, :scope > .nx-bento-skeleton');
    if (window.innerWidth < 640) {
      items.forEach(function (it) { it.style.gridRowEnd = ''; });
      return;
    }
    items.forEach(function (it) {
      var child = it.firstElementChild;
      var h = child ? child.getBoundingClientRect().height : it.getBoundingClientRect().height;
      if (h > 0) {
        var span = Math.max(1, Math.ceil((h + ROW_GAP) / ROW_UNIT));
        it.style.gridRowEnd = 'span ' + span;
      }
    });
  }

  function schedulePack(grid) {
    if (!grid) return;
    if (rafId) cancelAnimationFrame(rafId);
    rafId = requestAnimationFrame(function () {
      rafId = null;
      packGrid(grid);
    });
  }

  function observeItems(grid, nodes) {
    if (!grid) return;
    nodes.forEach(function (item) {
      if (ro) {
        ro.observe(item);
        if (item.firstElementChild) ro.observe(item.firstElementChild);
      }
      item.querySelectorAll('img').forEach(function (img) {
        if (!img.complete) {
          img.addEventListener('load', function () { schedulePack(grid); }, { once: true });
          img.addEventListener('error', function () { schedulePack(grid); }, { once: true });
        }
      });
    });
  }

  var grids = Array.prototype.slice.call(document.querySelectorAll('[data-nx-bento]'));
  if (!grids.length) return;

  if ('ResizeObserver' in window) {
    ro = new ResizeObserver(function () {
      grids.forEach(schedulePack);
    });
  }

  grids.forEach(function (grid) {
    if (ro) ro.observe(grid);
    observeItems(grid, Array.prototype.slice.call(grid.querySelectorAll(':scope > .nx-bento-item')));
    schedulePack(grid);
  });

  window.nhPackBentoMasonry = function () {
    grids.forEach(packGrid);
  };

  window.addEventListener('resize', function () { grids.forEach(schedulePack); });
  window.addEventListener('load', function () { grids.forEach(packGrid); });
  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(function () { grids.forEach(schedulePack); });
  }

  /* "+20 More" Paginated Showcase Loader */
  var moreBtn = document.getElementById('nxLoadMoreBtn');
  var moreWrap = document.getElementById('nxMoreWrap');
  var latestGrid = document.getElementById('nxLatestGrid');
  if (moreBtn && latestGrid) {
    var loadingMore = false;
    var defaultLabel = (moreBtn.querySelector('.nx-more-label') || {}).textContent || 'More';

    function addSkeletons(count) {
      var list = [];
      for (var s = 0; s < count; s++) {
        var sk = document.createElement('div');
        sk.className = 'nx-bento-skeleton';
        sk.setAttribute('aria-hidden', 'true');
        sk.innerHTML = '<div class="nx-bento-sk-card"><div class="nx-bento-sk-thumb"></div><div class="nx-bento-sk-lines"><span></span><span></span><span></span></div></div>';
        latestGrid.appendChild(sk);
        list.push(sk);
      }
      packGrid(latestGrid);
      return list;
    }

    moreBtn.addEventListener('click', function () {
      if (loadingMore || moreBtn.disabled) return;
      var apiUrl = moreBtn.getAttribute('data-url');
      var offset = parseInt(moreBtn.getAttribute('data-offset') || '20', 10);
      var limit = parseInt(moreBtn.getAttribute('data-limit') || '20', 10);
      if (!apiUrl) return;

      loadingMore = true;
      moreBtn.disabled = true;
      moreBtn.classList.add('is-more-loading');
      moreBtn.setAttribute('aria-busy', 'true');
      var lbl = moreBtn.querySelector('.nx-more-label');
      if (lbl) lbl.textContent = moreBtn.getAttribute('data-loading-text') || 'Loading…';

      var skels = addSkeletons(window.innerWidth < 640 ? 2 : 3);
      var sep = apiUrl.indexOf('?') === -1 ? '?' : '&';

      fetch(apiUrl + sep + 'offset=' + encodeURIComponent(offset) + '&limit=' + encodeURIComponent(limit), {
        method: 'GET',
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      .then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then(function (data) {
        skels.forEach(function (el) { if (el.parentNode) el.parentNode.removeChild(el); });
        if (data && data.html) {
          var tmp = document.createElement('div');
          tmp.innerHTML = data.html;
          var added = [];
          while (tmp.firstElementChild) {
            var node = tmp.firstElementChild;
            node.classList.add('nx-bento-enter');
            latestGrid.appendChild(node);
            added.push(node);
          }
          observeItems(latestGrid, added);
          packGrid(latestGrid);
          setTimeout(function () { packGrid(latestGrid); }, 120);
        }
        if (data && typeof data.next_offset === 'number') {
          moreBtn.setAttribute('data-offset', String(data.next_offset));
        }
        if (!data || !data.has_more || !data.count) {
          if (moreWrap && moreWrap.parentNode) {
            moreWrap.parentNode.removeChild(moreWrap);
          } else {
            moreBtn.hidden = true;
          }
          return;
        }
        loadingMore = false;
        moreBtn.disabled = false;
        moreBtn.classList.remove('is-more-loading');
        moreBtn.removeAttribute('aria-busy');
        if (lbl) lbl.textContent = defaultLabel;
      })
      .catch(function () {
        skels.forEach(function (el) { if (el.parentNode) el.parentNode.removeChild(el); });
        packGrid(latestGrid);
        loadingMore = false;
        moreBtn.disabled = false;
        moreBtn.classList.remove('is-more-loading');
        moreBtn.removeAttribute('aria-busy');
        if (lbl) lbl.textContent = defaultLabel;
      });
    });
  }
})();
