(function () {
  var drawer = document.getElementById('nahauDrawer');
  var overlay = document.getElementById('nahauOverlay');
  if (!drawer || !overlay) return;
  var lastFocus = null;
  var busy = false;
  var activeReturnUrl = '';
  var PENDING_VERIFY_KEY = 'nahau_pending_verify_v1';

  function current() { return drawer.querySelector('.nahau-panel.is-active'); }
  function byName(n) { return drawer.querySelector('.nahau-panel[data-panel="' + n + '"]'); }
  function focusFirst(panel, customEl) {
    if (customEl && typeof customEl.focus === 'function') { customEl.focus(); return; }
    var f = panel && panel.querySelector('input:not([type=hidden])');
    if (f) f.focus();
  }

  function savePendingVerify(email) {
    try {
      if (email) {
        sessionStorage.setItem(PENDING_VERIFY_KEY, JSON.stringify({ email: email, ts: Date.now() }));
      }
    } catch (e) {}
  }
  function clearPendingVerify() {
    try { sessionStorage.removeItem(PENDING_VERIFY_KEY); } catch (e) {}
  }
  function loadPendingVerify() {
    try {
      var raw = sessionStorage.getItem(PENDING_VERIFY_KEY);
      if (!raw) return null;
      var parsed = JSON.parse(raw);
      // Only resume if within the 10-minute OTP window
      if (parsed && parsed.email && (Date.now() - parsed.ts) < 600000) {
        return parsed.email;
      }
      clearPendingVerify();
    } catch (e) {}
    return null;
  }

  // Snappy smooth switch: current panel fades out quickly, next panel enters cleanly.
  function show(name, instant, focusTarget) {
    var next = byName(name), cur = current();
    if (!next || next === cur) {
      if (focusTarget) setTimeout(function () { focusFirst(next, focusTarget); }, 60);
      return;
    }
    if (busy && !instant) return;
    if (name !== 'verify') {
      // Leaving verify intentionally (e.g. clicking "Change email") clears mobile resume state
      if (cur && cur.getAttribute('data-panel') === 'verify') clearPendingVerify();
    }
    if (instant || !cur) {
      if (cur) cur.classList.remove('is-active', 'is-leaving');
      next.classList.add('is-active');
      if (focusTarget) setTimeout(function () { focusFirst(next, focusTarget); }, 60);
      return;
    }
    busy = true;
    drawer.style.setProperty('--d', '.02s');
    cur.classList.add('is-leaving');
    setTimeout(function () {
      cur.classList.remove('is-active', 'is-leaving');
      next.classList.add('is-active');
      drawer.scrollTop = 0;
      setTimeout(function () { focusFirst(next, focusTarget); busy = false; }, 140);
    }, 170);
  }

  function closeMobileNavIfOpen() {
    document.body.classList.remove('nav_activee', 'nh-menu-lock');
    document.querySelectorAll('#nhMobileDrawer, .maan-main-manu, .maan-menu-overlay, .maan-manu-bar .overlay').forEach(function (el) {
      el.classList.remove('is-open', 'active', 'open', 'nav_activee');
    });
  }

  function open(name, asModal, returnUrl) {
    closeMobileNavIfOpen();
    lastFocus = document.activeElement;
    if (name) show(name, true);
    if (asModal) {
      drawer.classList.add('as-modal');
    } else {
      drawer.classList.remove('as-modal');
    }
    var resolvedReturn = returnUrl || '';
    if (!resolvedReturn && !/\/(signin|signup|login|reset-password|forgot-password)(\/|$)/i.test(window.location.pathname)) {
      resolvedReturn = window.location.href;
    }
    if (resolvedReturn) {
      activeReturnUrl = resolvedReturn;
      drawer.querySelectorAll('input[name="return_to"]').forEach(function (inp) {
        inp.value = resolvedReturn;
      });
      drawer.querySelectorAll('a.nahau-google').forEach(function (lnk) {
        var base = lnk.getAttribute('data-base-href') || lnk.getAttribute('href').split('?')[0];
        lnk.setAttribute('data-base-href', base);
        lnk.setAttribute('href', base + '?return_to=' + encodeURIComponent(resolvedReturn));
      });
    }
    drawer.style.setProperty('--d', '.18s');
    drawer.classList.add('is-open');
    overlay.classList.add('is-open');
    drawer.setAttribute('aria-hidden', 'false');
    document.body.classList.add('nahau-lock');
    setTimeout(function () {
      var cur = current();
      var loginEmail = document.getElementById('nahauEmail');
      var loginPass = document.getElementById('nahauPass');
      if (cur && cur.getAttribute('data-panel') === 'login' && loginEmail && loginEmail.value.trim() && loginPass) {
        loginPass.focus();
      } else {
        focusFirst(cur);
      }
    }, 260);
  }

  function close() {
    clearPendingVerify();
    drawer.classList.remove('is-open');
    overlay.classList.remove('is-open');
    drawer.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('nahau-lock');
    setTimeout(function () {
      drawer.classList.remove('as-modal');
    }, 260);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  // Dedicated right-side "Get Started" drawer opener (never overwritten by _auth_modal)
  window.openNahauDrawer = function (panel, returnUrl) {
    open(panel || 'login', false, returnUrl || window.location.href);
  };

  // Globally accessible auth modal opener
  window.openNahauAuthModal = function (panel, returnUrl, centered) {
    open(panel || 'login', centered !== false, returnUrl || window.location.href);
  };

  // Immediate black loading spinner on "Continue with Google" links inside the Get Started drawer
  document.addEventListener('click', function (e) {
    var g = e.target.closest && e.target.closest('a.nahau-google');
    if (!g || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
    g.classList.add('is-loading');
    g.setAttribute('aria-busy', 'true');
  }, true);

  function clearGoogleSpin() {
    document.querySelectorAll('a.nahau-google.is-loading').forEach(function (g) {
      g.classList.remove('is-loading');
      g.removeAttribute('aria-busy');
    });
  }
  window.addEventListener('pageshow', clearGoogleSpin);
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') clearGoogleSpin();
  });

  document.addEventListener('click', function (e) {
    var sw = e.target.closest('[data-nahau-panel]');
    if (sw) { e.preventDefault(); show(sw.getAttribute('data-nahau-panel')); return; }
    if (e.target.closest('[data-nahau-open="drawer"]')) { e.preventDefault(); open('login'); }
    else if (e.target.closest('[data-nahau-close="drawer"]')) { close(); }
  });
  overlay.addEventListener('click', close);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

  // =========================================================================
  // Registration -> 6-Digit Email OTP Verification -> Pre-filled Login Flow
  // =========================================================================
  var regForm = document.getElementById('nahauRegisterForm');
  var regBtn = document.getElementById('nahauRegBtn');
  var regAlert = document.getElementById('nahauRegAlert');

  var verifyForm = document.getElementById('nahauVerifyForm');
  var verifyBtn = document.getElementById('nahauVerifyBtn');
  var verifyAlert = document.getElementById('nahauVerifyAlert');
  var verifyOk = document.getElementById('nahauVerifyOk');
  var verifyEmailText = document.getElementById('nahauVerifyEmailText');
  var verifyEmailInput = document.getElementById('nahauVerifyEmailInput');
  var verifyCodeHidden = document.getElementById('nahauVerifyCodeHidden');
  var resendBtn = document.getElementById('nahauResendBtn');
  var otpInputs = verifyForm ? Array.prototype.slice.call(verifyForm.querySelectorAll('.nahau-otp-digit')) : [];

  var loginForm = document.getElementById('nahauLoginForm');
  var loginEmail = document.getElementById('nahauEmail');
  var loginPass = document.getElementById('nahauPass');
  var loginNotice = document.getElementById('nahauLoginNotice');

  var resendTimer = null;

  function fetchWithTimeout(url, options, timeoutMs) {
    var ms = timeoutMs || 20000;
    if (typeof AbortController === 'undefined') {
      return fetch(url, options);
    }
    var ctrl = new AbortController();
    var timer = setTimeout(function () { ctrl.abort(); }, ms);
    var opts = Object.assign({}, options, { signal: ctrl.signal });
    return fetch(url, opts).finally(function () { clearTimeout(timer); });
  }

  function setBtnLoading(btn, loading) {
    if (!btn) return;
    if (loading) {
      btn.classList.add('is-loading');
      btn.setAttribute('aria-busy', 'true');
      btn.disabled = true;
    } else {
      btn.classList.remove('is-loading');
      btn.removeAttribute('aria-busy');
      btn.disabled = false;
    }
  }

  function showBox(el, msg) {
    if (!el) return;
    if (msg) {
      el.textContent = msg;
      el.hidden = false;
    } else {
      el.textContent = '';
      el.hidden = true;
    }
  }

  function clearRegErrors() {
    showBox(regAlert, '');
    if (!regForm) return;
    regForm.querySelectorAll('[data-field-err]').forEach(function (el) { el.textContent = ''; });
  }

  function syncOtpHidden() {
    if (!verifyCodeHidden) return '';
    var code = otpInputs.map(function (inp) { return inp.value.replace(/\D/g, ''); }).join('');
    verifyCodeHidden.value = code;
    otpInputs.forEach(function (inp) {
      inp.classList.toggle('is-filled', inp.value.trim().length === 1);
    });
    return code;
  }

  function clearOtpInputs() {
    otpInputs.forEach(function (inp) {
      inp.value = '';
      inp.classList.remove('is-filled');
    });
    if (verifyCodeHidden) verifyCodeHidden.value = '';
  }

  function distributeOtpDigits(digits, startIndex) {
    var clean = String(digits || '').replace(/\D/g, '').slice(0, 6);
    if (!clean) return;
    var start = (clean.length === 6) ? 0 : (startIndex || 0);
    for (var i = 0; i < clean.length && (start + i) < 6; i++) {
      otpInputs[start + i].value = clean.charAt(i);
    }
    syncOtpHidden();
    var targetIdx = Math.min(start + clean.length, 5);
    if (clean.length === 6 && verifyBtn) {
      // All 6 digits pasted/autofilled on Android or iOS: blur/focus verify smoothly
      otpInputs[5].focus();
    } else if (otpInputs[targetIdx]) {
      otpInputs[targetIdx].focus();
    }
  }

  function startResendCooldown(seconds) {
    if (!resendBtn) return;
    if (resendTimer) { clearInterval(resendTimer); resendTimer = null; }
    var remaining = parseInt(seconds, 10) || 60;
    var baseLabel = resendBtn.getAttribute('data-label') || 'Resend code';
    var waitLabel = resendBtn.getAttribute('data-wait') || 'Resend code in';

    function render() {
      if (remaining > 0) {
        resendBtn.disabled = true;
        resendBtn.textContent = waitLabel + ' ' + remaining + 's';
      } else {
        resendBtn.disabled = false;
        resendBtn.textContent = baseLabel;
        if (resendTimer) { clearInterval(resendTimer); resendTimer = null; }
      }
    }
    render();
    resendTimer = setInterval(function () {
      remaining -= 1;
      render();
    }, 1000);
  }

  // Android Gboard & iOS Safari resilient 6-box OTP input handling
  if (otpInputs.length === 6) {
    otpInputs.forEach(function (inp, idx) {
      inp.addEventListener('beforeinput', function (e) {
        // Android Gboard reliable backspace when current box is already empty
        if (e.inputType === 'deleteContentBackward' && !inp.value && idx > 0) {
          otpInputs[idx - 1].value = '';
          syncOtpHidden();
          otpInputs[idx - 1].focus();
          e.preventDefault();
        }
      });

      inp.addEventListener('input', function () {
        var digits = inp.value.replace(/\D/g, '');
        if (!digits) {
          inp.value = '';
          syncOtpHidden();
          return;
        }
        // iOS QuickType OTP autofill or Android paste of full 6-digit code into ANY box
        if (digits.length >= 2) {
          if (digits.length === 2 && idx < 5 && inp.dataset.prevVal === digits.charAt(0)) {
            // User typed a new digit over an existing single digit -> replace current box & advance
            inp.value = digits.charAt(1);
            inp.dataset.prevVal = inp.value;
            syncOtpHidden();
            otpInputs[idx + 1].focus();
            return;
          }
          distributeOtpDigits(digits, digits.length === 6 ? 0 : idx);
          return;
        }
        inp.value = digits;
        inp.dataset.prevVal = digits;
        syncOtpHidden();
        if (idx < 5) {
          otpInputs[idx + 1].focus();
        }
      });

      inp.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace') {
          if (!inp.value && idx > 0) {
            otpInputs[idx - 1].value = '';
            otpInputs[idx - 1].dataset.prevVal = '';
            syncOtpHidden();
            otpInputs[idx - 1].focus();
            e.preventDefault();
          } else {
            inp.dataset.prevVal = '';
          }
        } else if (e.key === 'ArrowLeft' && idx > 0) {
          otpInputs[idx - 1].focus();
          e.preventDefault();
        } else if (e.key === 'ArrowRight' && idx < 5) {
          otpInputs[idx + 1].focus();
          e.preventDefault();
        } else if (e.key === 'Enter' && idx === 5 && verifyForm) {
          // Pressing Done/Enter on last box submits cleanly
          if (typeof verifyForm.requestSubmit === 'function') {
            verifyForm.requestSubmit();
          }
        }
      });

      inp.addEventListener('paste', function (e) {
        var clipboard = e.clipboardData || window.clipboardData;
        var pasted = clipboard ? clipboard.getData('text') : '';
        var digits = pasted.replace(/\D/g, '').slice(0, 6);
        if (!digits) return;
        e.preventDefault();
        distributeOtpDigits(digits, digits.length === 6 ? 0 : idx);
      });

      inp.addEventListener('focus', function () {
        inp.dataset.prevVal = inp.value;
      });
    });
  }

  // Forgot password form: capture current page or activeReturnUrl so user resumes where they left off
  var forgotForm = document.getElementById('nahauForgotForm');
  if (forgotForm) {
    forgotForm.addEventListener('submit', function () {
      var rt = document.getElementById('nahauForgotReturnTo');
      if (rt && !rt.value.trim()) {
        rt.value = activeReturnUrl || window.location.href;
      }
    });
  }

  // Re-open on server-requested panel OR resume Verify panel if Android/iOS reloaded tab after switching to Gmail
  var start = drawer.getAttribute('data-nahau-start');
  if (start) {
    setTimeout(function () { open(start); }, 100);
  } else {
    var resumedEmail = loadPendingVerify();
    if (resumedEmail && verifyEmailInput && verifyEmailText) {
      verifyEmailText.textContent = resumedEmail;
      verifyEmailInput.value = resumedEmail;
      setTimeout(function () { open('verify'); }, 120);
    }
  }

  // Step 1: AJAX Register Submit (shows white loading spinner -> transitions to OTP panel)
  if (regForm) {
    regForm.addEventListener('submit', function (e) {
      e.preventDefault();
      clearRegErrors();

      if (!regForm.checkValidity()) {
        regForm.reportValidity();
        return;
      }

      var passEl = document.getElementById('nrPass');
      var pass2El = document.getElementById('nrPass2');
      if (passEl && pass2El && passEl.value !== pass2El.value) {
        var confErr = regForm.querySelector('[data-field-err="password_confirmation"]');
        if (confErr) confErr.textContent = 'The password confirmation does not match.';
        pass2El.focus();
        return;
      }

      setBtnLoading(regBtn, true);

      var formData = new FormData(regForm);
      fetchWithTimeout(regForm.action, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData,
        credentials: 'same-origin'
      }, 30000)
        .then(function (res) {
          if (res.status === 419) {
            showBox(regAlert, 'Your session expired. Reloading page...');
            setTimeout(function () { window.location.reload(); }, 900);
            return { status: 419, data: {} };
          }
          return res.json().catch(function () { return { ok: false, message: 'Unexpected server response.' }; })
            .then(function (data) { return { status: res.status, data: data }; });
        })
        .then(function (result) {
          setBtnLoading(regBtn, false);
          if (result.status === 419) return;
          var data = result.data || {};
          if (result.status >= 200 && result.status < 300 && data.ok) {
            var email = data.email || (document.getElementById('nrEmail') ? document.getElementById('nrEmail').value.trim() : '');
            if (verifyEmailText) verifyEmailText.textContent = email;
            if (verifyEmailInput) verifyEmailInput.value = email;
            savePendingVerify(email);
            clearOtpInputs();
            showBox(verifyAlert, '');
            showBox(verifyOk, data.message || '');
            startResendCooldown(data.cooldown || 60);
            show('verify', false, otpInputs[0]);
            return;
          }

          if (data.errors) {
            Object.keys(data.errors).forEach(function (field) {
              var slot = regForm.querySelector('[data-field-err="' + field + '"]');
              if (slot) slot.textContent = data.errors[field][0];
            });
          }
          if (data.message && !data.errors) {
            showBox(regAlert, data.message);
          } else if (result.status === 429) {
            showBox(regAlert, data.message || 'Too many attempts. Please wait a moment and try again.');
          }
        })
        .catch(function (err) {
          setBtnLoading(regBtn, false);
          var isTimeout = err && err.name === 'AbortError';
          showBox(regAlert, isTimeout
            ? 'Connection timed out while sending code. Please try again.'
            : 'Network error. Please check your internet connection and try again.');
        });
    });
  }

  // Step 2: AJAX Verify 6-Digit OTP Submit (shows white spinner -> transitions to Login panel with email pre-filled)
  if (verifyForm) {
    verifyForm.addEventListener('submit', function (e) {
      e.preventDefault();
      showBox(verifyAlert, '');
      showBox(verifyOk, '');

      var code = syncOtpHidden();
      if (!/^\d{6}$/.test(code)) {
        showBox(verifyAlert, 'Please enter all 6 digits of your verification code.');
        var firstEmpty = otpInputs.find(function (inp) { return !inp.value; }) || otpInputs[0];
        if (firstEmpty) firstEmpty.focus();
        return;
      }

      setBtnLoading(verifyBtn, true);

      var formData = new FormData(verifyForm);
      formData.set('code', code);

      fetchWithTimeout(verifyForm.action, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData,
        credentials: 'same-origin'
      }, 15000)
        .then(function (res) {
          if (res.status === 419) {
            showBox(verifyAlert, 'Your session expired. Reloading page...');
            setTimeout(function () { window.location.reload(); }, 900);
            return { status: 419, data: {} };
          }
          return res.json().catch(function () { return { ok: false, message: 'Unexpected server response.' }; })
            .then(function (data) { return { status: res.status, data: data }; });
        })
        .then(function (result) {
          setBtnLoading(verifyBtn, false);
          if (result.status === 419) return;
          var data = result.data || {};
          if (result.status >= 200 && result.status < 300 && data.ok) {
            if (resendTimer) { clearInterval(resendTimer); resendTimer = null; }
            clearPendingVerify();
            clearOtpInputs();
            if (regForm) regForm.reset();

            var verifiedEmail = data.email || (verifyEmailInput ? verifyEmailInput.value : '');
            if (loginEmail) loginEmail.value = verifiedEmail;
            if (loginPass) loginPass.value = '';
            if (loginForm) {
              var rt = loginForm.querySelector('input[name="return_to"]');
              if (rt) rt.value = activeReturnUrl || '';
            }
            showBox(loginNotice, data.message || 'Email verified! Enter your password to sign in.');

            show('login', false, loginPass);
            return;
          }

          showBox(verifyAlert, data.message || 'Invalid verification code. Please try again.');
          if (data.locked || data.expired) {
            clearOtpInputs();
          } else if (otpInputs[5]) {
            otpInputs[5].focus();
          }
        })
        .catch(function (err) {
          setBtnLoading(verifyBtn, false);
          var isTimeout = err && err.name === 'AbortError';
          showBox(verifyAlert, isTimeout
            ? 'Verification timed out. Please try again.'
            : 'Network error. Please check your internet connection and try again.');
        });
    });
  }

  // Resend OTP Code
  if (resendBtn && verifyForm) {
    resendBtn.addEventListener('click', function () {
      if (resendBtn.disabled) return;
      showBox(verifyAlert, '');
      showBox(verifyOk, '');

      var resendUrl = verifyForm.getAttribute('data-resend-url');
      var csrfInp = verifyForm.querySelector('input[name="_token"]');
      var email = verifyEmailInput ? verifyEmailInput.value.trim() : '';
      if (!resendUrl || !email) return;

      resendBtn.disabled = true;
      resendBtn.textContent = 'Sending...';

      var fd = new FormData();
      if (csrfInp) fd.append('_token', csrfInp.value);
      fd.append('email', email);

      fetchWithTimeout(resendUrl, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: fd,
        credentials: 'same-origin'
      }, 30000)
        .then(function (res) {
          if (res.status === 419) {
            showBox(verifyAlert, 'Your session expired. Reloading page...');
            setTimeout(function () { window.location.reload(); }, 900);
            return { status: 419, data: {} };
          }
          return res.json().catch(function () { return { ok: false, message: 'Could not resend code.' }; })
            .then(function (data) { return { status: res.status, data: data }; });
        })
        .then(function (result) {
          if (result.status === 419) return;
          var data = result.data || {};
          if (result.status >= 200 && result.status < 300 && data.ok) {
            savePendingVerify(email);
            clearOtpInputs();
            showBox(verifyOk, data.message || 'A new 6-digit code has been sent to your email.');
            startResendCooldown(data.cooldown || 60);
            if (otpInputs[0]) otpInputs[0].focus();
          } else {
            showBox(verifyAlert, data.message || 'Could not resend verification code.');
            if (data.cooldown) {
              startResendCooldown(data.cooldown);
            } else {
              resendBtn.disabled = false;
              resendBtn.textContent = resendBtn.getAttribute('data-label') || 'Resend code';
            }
          }
        })
        .catch(function (err) {
          var isTimeout = err && err.name === 'AbortError';
          showBox(verifyAlert, isTimeout
            ? 'Request timed out. Please try resending again.'
            : 'Network error. Please try again.');
          resendBtn.disabled = false;
          resendBtn.textContent = resendBtn.getAttribute('data-label') || 'Resend code';
        });
    });
  }
})();

/* password eye + standard form submit spinner */
(function () {
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-nahau-eye]');
    if (!b) return;
    var inp = b.parentNode && b.parentNode.querySelector('input');
    if (!inp) return;
    var show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    b.setAttribute('aria-pressed', show ? 'true' : 'false');
    b.setAttribute('aria-label', b.getAttribute(show ? 'data-hide' : 'data-show') || '');
    inp.focus();
  });
  document.addEventListener('submit', function (e) {
    if (e.target && (e.target.hasAttribute('data-nahau-ajax-register') || e.target.hasAttribute('data-nahau-ajax-verify'))) {
      return;
    }
    var btn = e.target.querySelector && e.target.querySelector('.nahau-login-btn');
    if (!btn || !e.target.checkValidity()) return;
    btn.classList.add('is-loading');
    btn.setAttribute('aria-busy', 'true');
  });
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('.nahau-login-btn.is-loading').forEach(function (b) {
      b.classList.remove('is-loading');
      b.removeAttribute('aria-busy');
      b.disabled = false;
    });
  });
})();
