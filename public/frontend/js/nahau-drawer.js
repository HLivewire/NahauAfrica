(function () {
  var drawer = document.getElementById('nahauDrawer');
  var overlay = document.getElementById('nahauOverlay');
  if (!drawer || !overlay) return;
  var lastFocus = null;
  var busy = false;

  function current() { return drawer.querySelector('.nahau-panel.is-active'); }
  function byName(n) { return drawer.querySelector('.nahau-panel[data-panel="' + n + '"]'); }
  function focusFirst(panel, customEl) {
    if (customEl && typeof customEl.focus === 'function') { customEl.focus(); return; }
    var f = panel && panel.querySelector('input:not([type=hidden])');
    if (f) f.focus();
  }

  // Smooth switch: current panel fades/slides out, then the next one fades/slides in (items staggered).
  function show(name, instant, focusTarget) {
    var next = byName(name), cur = current();
    if (!next || next === cur) {
      if (focusTarget) setTimeout(function () { focusFirst(next, focusTarget); }, 80);
      return;
    }
    if (busy && !instant) return;
    if (instant || !cur) {
      if (cur) cur.classList.remove('is-active', 'is-leaving');
      next.classList.add('is-active');
      if (focusTarget) setTimeout(function () { focusFirst(next, focusTarget); }, 80);
      return;
    }
    busy = true;
    drawer.style.setProperty('--d', '.05s');
    cur.classList.add('is-leaving');
    setTimeout(function () {
      cur.classList.remove('is-active', 'is-leaving');
      next.classList.add('is-active');
      drawer.scrollTop = 0;
      setTimeout(function () { focusFirst(next, focusTarget); busy = false; }, 420);
    }, 260);
  }

  function open(name, asModal, returnUrl) {
    lastFocus = document.activeElement;
    if (name) show(name, true);
    if (asModal) {
      drawer.classList.add('as-modal');
    } else {
      drawer.classList.remove('as-modal');
    }
    if (returnUrl) {
      drawer.querySelectorAll('input[name="return_to"]').forEach(function (inp) {
        inp.value = returnUrl;
      });
    }
    drawer.style.setProperty('--d', '.3s');
    drawer.classList.add('is-open');
    overlay.classList.add('is-open');
    drawer.setAttribute('aria-hidden', 'false');
    document.body.classList.add('nahau-lock');
    setTimeout(function () {
      var cur = current();
      var loginEmail = document.getElementById('nahauEmail');
      var loginPass = document.getElementById('nahauPass');
      // If opening Login with email already pre-filled (e.g. post-OTP verification), jump straight to Password.
      if (cur && cur.getAttribute('data-panel') === 'login' && loginEmail && loginEmail.value.trim() && loginPass) {
        loginPass.focus();
      } else {
        focusFirst(cur);
      }
    }, 400);
  }

  function close() {
    drawer.classList.remove('is-open');
    overlay.classList.remove('is-open');
    drawer.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('nahau-lock');
    setTimeout(function () {
      drawer.classList.remove('as-modal');
    }, 320);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  // Globally accessible auth modal opener
  window.openNahauAuthModal = function (panel, returnUrl, centered) {
    open(panel || 'login', centered !== false, returnUrl || window.location.href);
  };

  document.addEventListener('click', function (e) {
    var sw = e.target.closest('[data-nahau-panel]');
    if (sw) { e.preventDefault(); show(sw.getAttribute('data-nahau-panel')); return; }
    if (e.target.closest('[data-nahau-open="drawer"]')) { e.preventDefault(); open('login'); }
    else if (e.target.closest('[data-nahau-close="drawer"]')) { close(); }
  });
  overlay.addEventListener('click', close);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

  // Re-open on the right panel after a server round trip (errors, "account created", "link sent").
  var start = drawer.getAttribute('data-nahau-start');
  if (start) setTimeout(function () { open(start); }, 150);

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

  // Interactive 6-box OTP keyboard + paste handling
  if (otpInputs.length === 6) {
    otpInputs.forEach(function (inp, idx) {
      inp.addEventListener('input', function () {
        var digits = inp.value.replace(/\D/g, '');
        if (digits.length > 1) {
          // Handle browser autofill / multi-char input
          for (var i = 0; i < 6; i++) {
            otpInputs[i].value = digits.charAt(i) || '';
          }
          syncOtpHidden();
          otpInputs[Math.min(digits.length, 5)].focus();
          return;
        }
        inp.value = digits.slice(0, 1);
        syncOtpHidden();
        if (inp.value && idx < 5) {
          otpInputs[idx + 1].focus();
        }
      });

      inp.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace') {
          if (!inp.value && idx > 0) {
            otpInputs[idx - 1].value = '';
            syncOtpHidden();
            otpInputs[idx - 1].focus();
            e.preventDefault();
          }
        } else if (e.key === 'ArrowLeft' && idx > 0) {
          otpInputs[idx - 1].focus();
          e.preventDefault();
        } else if (e.key === 'ArrowRight' && idx < 5) {
          otpInputs[idx + 1].focus();
          e.preventDefault();
        }
      });

      inp.addEventListener('paste', function (e) {
        var pasted = (e.clipboardData || window.clipboardData).getData('text') || '';
        var digits = pasted.replace(/\D/g, '').slice(0, 6);
        if (!digits) return;
        e.preventDefault();
        for (var i = 0; i < 6; i++) {
          otpInputs[i].value = digits.charAt(i) || '';
        }
        syncOtpHidden();
        var nextIdx = Math.min(digits.length, 5);
        otpInputs[nextIdx].focus();
      });

      inp.addEventListener('focus', function () {
        inp.select();
      });
    });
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
      fetch(regForm.action, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData,
        credentials: 'same-origin'
      })
        .then(function (res) {
          return res.json().catch(function () { return { ok: false, message: 'Unexpected server response.' }; })
            .then(function (data) { return { status: res.status, data: data }; });
        })
        .then(function (result) {
          setBtnLoading(regBtn, false);
          var data = result.data || {};
          if (result.status >= 200 && result.status < 300 && data.ok) {
            // Prepare Verify panel with the registered email
            var email = data.email || (document.getElementById('nrEmail') ? document.getElementById('nrEmail').value.trim() : '');
            if (verifyEmailText) verifyEmailText.textContent = email;
            if (verifyEmailInput) verifyEmailInput.value = email;
            clearOtpInputs();
            showBox(verifyAlert, '');
            showBox(verifyOk, data.message || '');
            startResendCooldown(data.cooldown || 60);
            // Smoothly switch to Verify panel in the same drawer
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
        .catch(function () {
          setBtnLoading(regBtn, false);
          showBox(regAlert, 'Network error. Please check your internet connection and try again.');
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

      fetch(verifyForm.action, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData,
        credentials: 'same-origin'
      })
        .then(function (res) {
          return res.json().catch(function () { return { ok: false, message: 'Unexpected server response.' }; })
            .then(function (data) { return { status: res.status, data: data }; });
        })
        .then(function (result) {
          setBtnLoading(verifyBtn, false);
          var data = result.data || {};
          if (result.status >= 200 && result.status < 300 && data.ok) {
            if (resendTimer) { clearInterval(resendTimer); resendTimer = null; }
            clearOtpInputs();
            if (regForm) regForm.reset();

            // Pre-fill Login panel email & clear return_to so signing in redirects straight to dashboard
            var verifiedEmail = data.email || (verifyEmailInput ? verifyEmailInput.value : '');
            if (loginEmail) loginEmail.value = verifiedEmail;
            if (loginPass) loginPass.value = '';
            if (loginForm) {
              var rt = loginForm.querySelector('input[name="return_to"]');
              if (rt) rt.value = '';
            }
            showBox(loginNotice, data.message || 'Email verified! Enter your password to sign in.');

            // Transition in the SAME drawer to Login and focus Password input
            show('login', false, loginPass);
            return;
          }

          showBox(verifyAlert, data.message || 'Invalid verification code. Please try again.');
          if (data.locked || data.expired) {
            clearOtpInputs();
          } else if (otpInputs[0]) {
            otpInputs[5].focus();
          }
        })
        .catch(function () {
          setBtnLoading(verifyBtn, false);
          showBox(verifyAlert, 'Network error. Please check your internet connection and try again.');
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

      fetch(resendUrl, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: fd,
        credentials: 'same-origin'
      })
        .then(function (res) {
          return res.json().catch(function () { return { ok: false, message: 'Could not resend code.' }; })
            .then(function (data) { return { status: res.status, data: data }; });
        })
        .then(function (result) {
          var data = result.data || {};
          if (result.status >= 200 && result.status < 300 && data.ok) {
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
        .catch(function () {
          showBox(verifyAlert, 'Network error. Please try again.');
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
    // AJAX register & verify forms handle their own loading state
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
