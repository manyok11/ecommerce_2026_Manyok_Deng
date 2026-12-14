/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/assets/js/forms.js
 * AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Boilerplate HTML structure and CSS layout patterns for some pages were drafted with AI, which I then
 *     restyled to match the brand.
 * Why AI was used: I used AI for repetitive boilerplate (HTML structure, CSS patterns) so I could spend
 * more time on the business logic, testing and content — the parts only I could do. I also used ChatGPT
 * to debug errors I was stuck on and to understand unfamiliar PHP patterns.
 * Implications: I read and tested every AI suggestion before using it. If I could not explain a line I
 * rewrote it. For security and payment code I cross-checked AI suggestions against the official
 * documentation. I am responsible for this code and I can explain how all of it works.
 *
 * My own contribution:
 *   - I chose AFRI General Trading in Juba as the business, met the owner, and agreed what the site needs
 *     to do.
 *   - Every product, price, description and category came from me — the AI has no knowledge of this
 *     business.
 *   - I decided what each page looks like, what goes on it, and what the user journey should feel like.
 *   - I tested every feature by hand: in the browser, with JavaScript off, on a phone, and against the
 *     lecturer checklist.
 *   - I found and fixed bugs during testing. When something did not work I debugged it myself.
 * Why I did these myself: These parts depend on knowing the business, the customers and what the course
 * requires. No AI can do that for me.
 * END AI DECLARATION
 */
/*
 * Form helpers (front-end layer of validation).
 *
 * This file only improves the experience: clear messages next to each field, a show/hide password
 * button, a live password checklist and "Please wait..." feedback while a form is sending.
 * It is NOT the security layer. If JavaScript is switched off, the browser's own HTML checks
 * (required, pattern, minlength...) still run, and every rule is checked again in PHP on the server.
 */
(function () {
  'use strict';

  var EYE = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  var EYE_OFF = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1M6.6 6.6C3.8 8.4 2 12 2 12s3.6 7 10 7a10 10 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

  /* ---------- 1. Show / hide password ("eye") button on every password field ---------- */
  function addEye(input) {
    if (input.dataset.eye) return;
    input.dataset.eye = '1';
    var wrap = document.createElement('div');
    wrap.className = 'pw-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pw-eye';
    btn.setAttribute('aria-label', 'Show password');
    btn.setAttribute('aria-pressed', 'false');
    btn.title = 'Show password';
    btn.innerHTML = EYE;
    btn.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = show ? EYE_OFF : EYE;
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      btn.title = show ? 'Hide password' : 'Show password';
      input.focus();
    });
    wrap.appendChild(btn);
    // Never leave a password visible when the form is sent.
    if (input.form) input.form.addEventListener('submit', function () { input.type = 'password'; });
  }
  document.querySelectorAll('input[type="password"]').forEach(addEye);

  /* ---------- 2. Live password checklist (same rules as password_policy_error() in PHP) ---------- */
  var RULES = {
    len: function (v) { return v.length >= 12; },
    upper: function (v) { return /\p{Lu}/u.test(v); },
    lower: function (v) { return /\p{Ll}/u.test(v); },
    num: function (v) { return /\p{N}/u.test(v); },
    sym: function (v) { return /[^\p{L}\p{N}\s]/u.test(v); },
    edge: function (v) { return v.length > 0 && v === v.trim(); }
  };
  function passwordProblem(v) {
    if (!RULES.len(v)) return 'Use at least 12 characters (you have ' + v.length + ').';
    if (!RULES.edge(v)) return 'Remove the spaces at the start or end of your password.';
    if (!RULES.upper(v)) return 'Add at least one capital letter (A-Z).';
    if (!RULES.lower(v)) return 'Add at least one small letter (a-z).';
    if (!RULES.num(v)) return 'Add at least one number (0-9).';
    if (!RULES.sym(v)) return 'Add at least one symbol, such as ! @ # $ or %.';
    return '';
  }
  document.querySelectorAll('input[data-strength]').forEach(function (input) {
    var list = document.getElementById('pw-rules');
    if (!list) return;
    var meter = document.createElement('div');
    meter.className = 'pw-meter';
    meter.innerHTML = '<span></span><b aria-live="polite"></b>';
    list.parentNode.insertBefore(meter, list);
    function update() {
      var v = input.value, met = 0;
      list.querySelectorAll('li[data-rule]').forEach(function (li) {
        var ok = RULES[li.dataset.rule](v);
        li.classList.toggle('ok', ok);
        if (ok) met++;
      });
      var level = v.length === 0 ? 0 : met <= 3 ? 1 : met <= 5 ? 2 : v.length >= 16 ? 4 : 3;
      meter.dataset.level = level;
      meter.querySelector('b').textContent = ['', 'Weak', 'Getting there', 'Strong', 'Very strong'][level];
      input.setCustomValidity(v === '' ? '' : passwordProblem(v));
    }
    input.addEventListener('input', update);
    update();
  });

  /* ---------- 3. Inline validation for forms marked data-validate ---------- */
  function labelFor(el) {
    var l = el.id && document.querySelector('label[for="' + el.id + '"]');
    var t = l ? l.textContent : (el.getAttribute('aria-label') || el.name || 'this field');
    return t.replace(/\(optional\)/i, '').replace(/\s+/g, ' ').trim().toLowerCase();
  }
  function messageFor(el) {
    var v = el.validity, name = labelFor(el);
    if (v.valueMissing) {
      if (el.type === 'checkbox') return 'Please tick this box to continue.';
      if (el.type === 'radio') return 'Please choose one option.';
      if (el.hasAttribute('data-match')) return 'Please type the same password again.';
      return 'Please enter your ' + name + '.';
    }
    if (v.customError) return el.validationMessage;
    if (v.typeMismatch && el.type === 'email') return 'Enter a valid email address, such as name@example.com.';
    if (v.tooShort) return 'Use at least ' + el.minLength + ' characters (you have ' + el.value.length + ').';
    if (v.tooLong) return 'Use at most ' + el.maxLength + ' characters.';
    if (v.patternMismatch) return el.title || 'Please check the format of this field.';
    if (v.rangeUnderflow) return 'Enter ' + el.min + ' or more.';
    if (v.rangeOverflow) return 'Enter ' + el.max + ' or less.';
    if (v.stepMismatch || v.badInput) return 'Enter a whole number.';
    return el.validationMessage || 'Please check this field.';
  }
  function fieldBox(el) { return el.closest('.field') || el.parentNode; }
  function showError(el, msg) {
    var box = fieldBox(el), id = (el.id || el.name) + '-error', node = document.getElementById(id);
    if (!msg) {
      el.removeAttribute('aria-invalid');
      box.classList.remove('has-error');
      if (node) node.remove();
      return;
    }
    if (!node) {
      node = document.createElement('div');
      node.className = 'field-error';
      node.id = id;
      node.setAttribute('role', 'alert');
      box.appendChild(node);
    }
    node.textContent = msg;
    el.setAttribute('aria-invalid', 'true');
    var d = (el.getAttribute('aria-describedby') || '').split(' ');
    if (d.indexOf(id) < 0) el.setAttribute('aria-describedby', d.concat(id).join(' ').trim());
    box.classList.add('has-error');
  }

  // Tidy whitespace the same way the server does: trim, and collapse repeated spaces in one-line fields.
  function tidy(el) {
    if (el.type === 'password' || el.type === 'file' || el.type === 'checkbox' || el.type === 'radio' || el.tagName === 'SELECT') return;
    var v = el.tagName === 'TEXTAREA' ? el.value.trim() : el.value.replace(/\s+/g, ' ').trim();
    if (v !== el.value) el.value = v;
  }

  function checkField(el, form) {
    if (el.disabled || !el.willValidate) return true;
    // Conditional "required", e.g. the delivery address is needed only when Delivery is chosen.
    var cond = el.getAttribute('data-required-if');
    if (cond) {
      var parts = cond.split('='), picked = form.querySelector('[name="' + parts[0] + '"]:checked');
      el.required = !!picked && picked.value === parts[1];
    }
    // Confirm-password fields must match the original.
    var matchId = el.getAttribute('data-match');
    if (matchId) {
      var other = document.getElementById(matchId);
      el.setCustomValidity(other && el.value !== '' && el.value !== other.value ? 'The two passwords do not match.' : '');
    }
    // Text made only of symbols or spaces is not accepted for names, messages and titles.
    if ((el.tagName === 'TEXTAREA' || el.dataset.rule === 'person_name' || el.dataset.rule === 'title') && el.value !== '' && !matchId) {
      el.setCustomValidity(/[\p{L}\p{N}]/u.test(el.value) ? '' : 'Please use real words, not only symbols.');
    }
    var ok = el.checkValidity();
    if (el.type === 'radio') {
      form.querySelectorAll('input[type="radio"][name="' + el.name + '"]').forEach(function (r) { r.setAttribute('aria-invalid', ok ? 'false' : 'true'); });
      return ok;
    }
    showError(el, ok ? '' : messageFor(el));
    return ok;
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.noValidate = true;   // we show friendlier messages ourselves; the browser's checks still apply without JS
    var fields = function () { return Array.prototype.slice.call(form.elements).filter(function (el) { return el.name && el.type !== 'hidden' && el.type !== 'submit' && el.type !== 'button'; }); };
    fields().forEach(function (el) {
      el.addEventListener('blur', function () { tidy(el); if (el.value !== '' || el.dataset.touched) { el.dataset.touched = '1'; checkField(el, form); } });
      el.addEventListener('input', function () { if (el.getAttribute('aria-invalid') === 'true') checkField(el, form); });
      el.addEventListener('change', function () { if (el.type === 'checkbox' || el.type === 'radio' || el.tagName === 'SELECT') checkField(el, form); });
    });
    form.addEventListener('submit', function (e) {
      var first = null;
      fields().forEach(function (el) {
        tidy(el);
        if (!checkField(el, form) && !first) first = el;
      });
      if (first) {
        e.preventDefault();
        e.stopImmediatePropagation();
        first.focus();
        var summary = form.querySelector('.form-summary');
        if (!summary) {
          summary = document.createElement('div');
          summary.className = 'flash flash-error form-summary';
          summary.setAttribute('role', 'alert');
          form.insertBefore(summary, form.firstElementChild);
        }
        var n = form.querySelectorAll('[aria-invalid="true"]').length;
        summary.textContent = n > 1 ? 'Please correct the ' + n + ' highlighted fields.' : 'Please correct the highlighted field.';
      } else {
        var s = form.querySelector('.form-summary');
        if (s) s.remove();
      }
    }, true);   // capture: runs before other submit handlers (e.g. the confirmation dialog)
  });

  /* ---------- 4. "Please wait..." feedback and no double submissions ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || (form.method || '').toLowerCase() !== 'post') return;
    if (form.dataset.sending === '1') { e.preventDefault(); return; }   // second click while the first is sending
    form.dataset.sending = '1';
    var btn = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
    if (btn) {
      btn.dataset.label = btn.innerHTML;
      btn.classList.add('is-loading');
      btn.setAttribute('aria-busy', 'true');
      btn.innerHTML = '<span class="spin" aria-hidden="true"></span>' + (btn.getAttribute('data-loading') || 'Please wait...');
      // Disable after the browser has captured the button's own name/value for the submission.
      setTimeout(function () { btn.disabled = true; }, 0);
    }
  });
  // Coming back with the browser's Back button restores the page from memory: re-enable the buttons.
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-sending]').forEach(function (f) { delete f.dataset.sending; });
    document.querySelectorAll('button.is-loading').forEach(function (b) {
      b.disabled = false; b.classList.remove('is-loading'); b.removeAttribute('aria-busy');
      if (b.dataset.label) b.innerHTML = b.dataset.label;
    });
  });

  /* ---------- 5. Character counters for long text boxes ---------- */
  document.querySelectorAll('textarea[maxlength]').forEach(function (t) {
    var c = document.createElement('div');
    c.className = 'char-count';
    c.setAttribute('aria-live', 'polite');
    t.insertAdjacentElement('afterend', c);
    function upd() { c.textContent = t.value.length + ' / ' + t.maxLength; c.classList.toggle('near', t.value.length > t.maxLength * 0.9); }
    t.addEventListener('input', upd);
    upd();
  });
})();
