/* ==========================================================================
   Sorglosverkauf – assets/js/app.js
   Wizard und UI für alle Seiten. Kein Framework, keine Inline-Scripts,
   CSP-kompatibel. Jeder Baustein prüft selbst, ob sein Markup vorhanden ist,
   damit die Datei auf allen Seiten (Start, danke.php, Impressum, Datenschutz,
   404) fehlerfrei laufen kann.
   ========================================================================== */
(function () {
  'use strict';

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var API = 'api/';

  /* ---------- kleine Helfer ---------- */
  function jsonFetch(url, signal) {
    return fetch(url, { signal: signal, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      });
  }
  function debounce(fn, ms) {
    var t = null, lastArgs = null;
    return function () {
      lastArgs = arguments;
      if (t) clearTimeout(t);
      t = setTimeout(function () { t = null; fn.apply(null, lastArgs); }, ms);
    };
  }

  /* ---------- Mobiles Menü (alle Seiten) ---------- */
  function initMenu() {
    var menuBtn = $('#menuBtn'), mnav = $('#mobileNav');
    if (!menuBtn || !mnav) return;
    function closeMenu() { mnav.hidden = true; menuBtn.setAttribute('aria-expanded', 'false'); menuBtn.setAttribute('aria-label', 'Menü öffnen'); }
    menuBtn.addEventListener('click', function () {
      var open = mnav.hidden;
      mnav.hidden = !open; menuBtn.setAttribute('aria-expanded', String(open)); menuBtn.setAttribute('aria-label', open ? 'Menü schließen' : 'Menü öffnen');
    });
    $$('a', mnav).forEach(function (a) { a.addEventListener('click', closeMenu); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !mnav.hidden) { closeMenu(); menuBtn.focus(); } });
    window.addEventListener('resize', function () { if (window.innerWidth > 1000) closeMenu(); });
  }

  /* ---------- Header-Schatten (alle Seiten) ---------- */
  function initHeader() {
    var hdr = $('.site-header');
    if (!hdr) return;
    function onScroll() { hdr.classList.toggle('scrolled', window.scrollY > 8); }
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  }

  /* ---------- Dialoge (Bildnachweis) ---------- */
  function initDialogs() {
    var lastTrigger = null;
    $$('[data-open]').forEach(function (b) {
      b.addEventListener('click', function () {
        var d = document.getElementById(b.getAttribute('data-open'));
        if (!d) return;
        lastTrigger = b;
        if (d.showModal) d.showModal(); else d.setAttribute('open', '');
      });
    });
    $$('dialog').forEach(function (d) {
      d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
      d.addEventListener('close', function () { if (lastTrigger) lastTrigger.focus(); });
      $$('[data-close]', d).forEach(function (b) { b.addEventListener('click', function () { d.close(); }); });
    });
  }

  /* ---------- Cookie-Einwilligung (echtes Opt-in, alle Seiten) ---------- */
  function initCookie() {
    var ck = $('#cookie');
    if (!ck) return;
    var KEY = 'sv-consent-v1';
    function store(v) { try { localStorage.setItem(KEY, v); } catch (e) { /* Storage blockiert: Banner kommt beim Besuch wieder */ } }
    function read() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
    function loadAnalytics() {
      var id = (window.SV_CONFIG && window.SV_CONFIG.analyticsId) || '';
      if (!id || $('#gaScript')) return; /* ohne konfigurierte ID wird nichts geladen */
      var s = document.createElement('script');
      s.id = 'gaScript';
      s.async = true;
      s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
      document.head.appendChild(s);
      window.dataLayer = window.dataLayer || [];
      function gtag() { window.dataLayer.push(arguments); }
      window.gtag = window.gtag || gtag;
      window.gtag('js', new Date());
      window.gtag('config', id, { anonymize_ip: true });
    }
    function paint(v) {
      var on = v === 'analytics';
      var chip = $('#consentText');
      if (chip) chip.textContent = on ? 'Analyse: an' : 'Analyse: aus';
      var sw = $('#ckAnalytics');
      if (sw) sw.checked = on;
      var st = $('#ckStatus');
      if (st) {
        st.textContent = on
          ? ((window.SV_CONFIG && window.SV_CONFIG.analyticsId)
            ? 'Google Analytics ist erlaubt und wird geladen.'
            : 'Google Analytics ist erlaubt, aber derzeit nicht konfiguriert. Es werden keine Analyse-Cookies gesetzt.')
          : 'Google Analytics ist deaktiviert. Es werden keine Analyse-Cookies von Google gesetzt.';
      }
      if (on) loadAnalytics(); /* gtag wird NUR HIER nachgeladen, nie vorher */
    }
    function decide(v) { store(v); paint(v); ck.hidden = true; var s = $('#ckSave'); if (s) s.hidden = true; }
    var acc = $('#ckAccept'), rej = $('#ckReject'), save = $('#ckSave');
    if (acc) acc.addEventListener('click', function () { decide('analytics'); });
    if (rej) rej.addEventListener('click', function () { decide('necessary'); });
    if (save) save.addEventListener('click', function () { decide($('#ckAnalytics').checked ? 'analytics' : 'necessary'); });
    var toggle = $('#ckToggle');
    if (toggle) {
      toggle.addEventListener('click', function () {
        var o = $('#cookieOpts'), open = o.hidden;
        o.hidden = !open; toggle.setAttribute('aria-expanded', String(open));
        var s = $('#ckSave'); if (s) s.hidden = !open;
      });
    }
    var reopen = $('#reopenCookie');
    if (reopen) reopen.addEventListener('click', function () { ck.hidden = false; if (toggle) toggle.focus(); });
    var saved = read();
    paint(saved);
    if (!saved) ck.hidden = false;
  }

  /* ---------- Jahr im Footer ---------- */
  function initYear() {
    var yr = $('#yr');
    if (yr) yr.textContent = String(new Date().getFullYear());
  }

  /* ==========================================================================
     Anfrage-Wizard (nur Startseite)
     ========================================================================== */
  function initWizard() {
    var form = $('#wizForm');
    if (!form) return;

    /* ---------- State ---------- */
    var STEPS = 7;
    var LABELS = ['Fahrzeug', 'Modell', 'Details', 'Weitere Daten', 'Zustand', 'Kontakt', 'Prüfen'];
    var state = { tab: 'hsn', brand: '', brandHsns: [], hsnVehicle: null, viaHsn: false, photos: [] };
    var step = 1;

    /* ---------- Fehleranzeigen ---------- */
    var ERR_ICON = '<svg class="ico" aria-hidden="true"><use href="#i-alert"/></svg>';
    function setErr(id, msg, fieldEl) {
      var e = $('#e-' + id);
      if (!e) return;
      if (msg) { e.innerHTML = ERR_ICON + '<span></span>'; e.lastChild.textContent = msg; e.classList.add('show'); }
      else { e.innerHTML = ''; e.classList.remove('show'); }
      if (fieldEl) { if (msg) fieldEl.setAttribute('aria-invalid', 'true'); else fieldEl.removeAttribute('aria-invalid'); }
    }
    function clearOnInput(el, id) {
      el.addEventListener('input', function () { setErr(id, '', el); });
      el.addEventListener('change', function () { setErr(id, '', el); });
    }
    function val(id) { return ($('#' + id).value || '').trim(); }
    function radio(name) { var r = $('input[name="' + name + '"]:checked'); return r ? r.value : ''; }

    /* ---------- Füllzeit und Token beim ersten Interagieren starten ---------- */
    var startLogged = false;
    function logStart() {
      if (startLogged) return;
      startLogged = true;
      $('#svStart').value = String(Date.now());
      ensureToken().catch(function () { /* Beim Absenden wird es erneut versucht. */ });
    }
    form.addEventListener('input', logStart, { passive: true });
    form.addEventListener('change', logStart, { passive: true });
    form.addEventListener('submit', logStart, { passive: true });

    /* ---------- CSRF, dynamischer Honeypot und lokale Rechenaufgabe ---------- */
    var tokenPromise = null, powChallenge = '', powDifficulty = 0;
    function ensureToken() {
      if ($('#csrfToken').value) return Promise.resolve($('#csrfToken').value);
      if (!tokenPromise) {
        tokenPromise = jsonFetch(API + 'token.php').then(function (d) {
          if (!d || !d.token || !d.challenge || !d.hp_name || !d.difficulty) throw new Error('kein Token');
          $('#csrfToken').value = d.token;
          $('#hpField').name = d.hp_name;
          powChallenge = d.challenge;
          powDifficulty = Number(d.difficulty);
          return d.token;
        }).catch(function (e) {
          tokenPromise = null;
          throw e;
        });
      }
      return tokenPromise;
    }
    function hasLeadingZeroBits(buffer, difficulty) {
      var bytes = new Uint8Array(buffer);
      for (var bit = 0; bit < difficulty; bit++) {
        if (bytes[bit >> 3] & (1 << (7 - (bit & 7)))) return false;
      }
      return true;
    }
    function solvePow() {
      if (!window.crypto || !window.crypto.subtle || !window.TextEncoder || !powChallenge || powDifficulty < 1) {
        return Promise.reject(new Error('pow'));
      }
      var encoder = new TextEncoder(), nonce = 0;
      function next() {
        if (nonce > 20000000) return Promise.reject(new Error('pow'));
        var candidate = String(nonce++);
        return window.crypto.subtle.digest('SHA-256', encoder.encode(powChallenge + ':' + candidate)).then(function (buffer) {
          if (hasLeadingZeroBits(buffer, powDifficulty)) return candidate;
          /* Kurz an den Browser zurückgeben, damit die Oberfläche reagieren kann. */
          if (nonce % 250 === 0) return new Promise(function (resolve) { setTimeout(resolve, 0); }).then(next);
          return next();
        });
      }
      return next();
    }

    /* ---------- Schritt 1: Tabs ---------- */
    var tabs = [$('#tab-hsn'), $('#tab-brand')];
    function setTab(which, focus) {
      state.tab = which;
      tabs.forEach(function (t) {
        var on = t.id === 'tab-' + which;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
      });
      $('#panel-hsn').hidden = which !== 'hsn';
      $('#panel-brand').hidden = which !== 'brand';
      setErr('hsn', ''); setErr('brand', '');
      if (which === 'brand' && !brandsLoaded) loadTopBrands();
      if (focus) $('#tab-' + which).focus();
    }
    tabs.forEach(function (t) {
      t.addEventListener('click', function () { setTab(t.id.replace('tab-', ''), false); });
      t.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft' || e.key === 'Home' || e.key === 'End') {
          e.preventDefault();
          setTab(state.tab === 'hsn' ? 'brand' : 'hsn', true);
        }
      });
    });

    /* ---------- HSN/TSN-Lookup über den Server ---------- */
    var hsnEl = $('#hsn'), tsnEl = $('#tsn');
    var lookupCtrl = null;
    var doLookup = debounce(function () {
      var h = hsnEl.value.replace(/\D/g, '').slice(0, 4);
      var t = tsnEl.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 3);
      hsnEl.value = h; tsnEl.value = t;
      var msg = $('#lookupMsg'), card = $('#vehicleCard');
      state.hsnVehicle = null; card.hidden = true;
      msg.textContent = ''; msg.classList.remove('bad');
      setErr('hsn', '');
      hsnEl.removeAttribute('aria-invalid'); tsnEl.removeAttribute('aria-invalid');
      if (h.length !== 4 || t.length !== 3) return;

      if (lookupCtrl) lookupCtrl.abort();
      lookupCtrl = new AbortController();
      jsonFetch(API + 'hsn-tsn.php?action=lookup&hsn=' + encodeURIComponent(h) + '&tsn=' + encodeURIComponent(t), lookupCtrl.signal)
        .then(function (d) {
          if (d && d.found) {
            state.hsnVehicle = d;
            $('#vehicleName').textContent = d.make_display + ' ' + d.model;
            $('#vehicleMeta').textContent = 'HSN ' + h + ' · TSN ' + t;
            card.hidden = false;
          } else if (d && d.found === false) {
            msg.classList.add('bad');
            msg.textContent = 'Zu dieser Kombination haben wir keinen Treffer. Prüfen Sie die Eingabe oder wählen Sie die Marke manuell.';
          }
        })
        .catch(function (e) {
          if (e.name === 'AbortError') return;
          msg.classList.add('bad');
          msg.textContent = 'Fahrzeugsuche gerade nicht erreichbar. Sie können die Marke manuell wählen.';
        });
    }, 300);
    hsnEl.addEventListener('input', doLookup);
    tsnEl.addEventListener('input', doLookup);

    /* ---------- Marken: Top-20-Raster + Suche über alle KBA-Hersteller ---------- */
    var grid = $('#brandGrid'), search = $('#brandSearch');
    var brandsLoaded = false;
    var topBrandsData = null;
    var searchCtrl = null;

    function brandBtn(b) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'brand-btn';
      btn.setAttribute('aria-pressed', state.brand === b.name ? 'true' : 'false');
      btn.dataset.brand = b.name;
      if (b.logo) {
        var img = document.createElement('img');
        img.className = 'brand-logo';
        img.src = 'assets/brands/' + encodeURIComponent(b.logo) + '-128.webp';
        img.srcset = 'assets/brands/' + encodeURIComponent(b.logo) + '-256.webp 2x';
        img.alt = '';
        img.loading = 'lazy';
        img.decoding = 'async';
        img.width = 26; img.height = 26;
        btn.appendChild(img);
      }
      var span = document.createElement('span');
      span.textContent = b.name;
      btn.appendChild(span);
      btn.addEventListener('click', function () { pickBrand(b.name, b.hsn || []); });
      return btn;
    }
    function renderBrandList(list, query) {
      grid.innerHTML = '';
      list.forEach(function (b) { grid.appendChild(brandBtn(b)); });
      if (query && !list.some(function (b) { return b.name.toLowerCase() === query.toLowerCase(); })) {
        var other = document.createElement('button');
        other.type = 'button';
        other.className = 'btn btn-line btn-sm brand-more';
        other.textContent = '„' + query + '“ als Marke verwenden';
        other.addEventListener('click', function () { pickBrand(query, []); });
        grid.appendChild(other);
      }
    }
    function loadTopBrands() {
      grid.innerHTML = '';
      var loading = document.createElement('p');
      loading.textContent = 'Marken werden geladen …';
      grid.appendChild(loading);
      jsonFetch(API + 'hsn-tsn.php?action=top-brands').then(function (d) {
        brandsLoaded = true;
        topBrandsData = (d && d.results) || [];
        renderBrandList(topBrandsData, '');
      }).catch(function () {
        grid.innerHTML = '';
        var retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'btn btn-line btn-sm brand-more';
        retry.textContent = 'Marken konnten nicht geladen werden – erneut versuchen';
        retry.addEventListener('click', function () { brandsLoaded = false; loadTopBrands(); });
        grid.appendChild(retry);
        showOtherWrap(true);
      });
    }
    var runBrandSearch = debounce(function () {
      var q = search.value.trim();
      if (q.length < 2) {
        if (brandsLoaded && topBrandsData) renderBrandList(topBrandsData, '');
        return;
      }
      if (searchCtrl) searchCtrl.abort();
      searchCtrl = new AbortController();
      jsonFetch(API + 'hsn-tsn.php?action=brands&q=' + encodeURIComponent(q), searchCtrl.signal)
        .then(function (d) { renderBrandList((d && d.results) || [], q); })
        .catch(function (e) {
          if (e.name === 'AbortError') return;
          grid.innerHTML = '';
          var p = document.createElement('p');
          p.textContent = 'Suche gerade nicht erreichbar. Sie können die Marke unten frei eingeben.';
          grid.appendChild(p);
          showOtherWrap(true);
        });
    }, 300);
    search.addEventListener('input', runBrandSearch);

    /* Andere Marke */
    var otherWrap = $('#otherWrap');
    function showOtherWrap(show) {
      otherWrap.hidden = !show;
    }
    $('#otherApply').addEventListener('click', function () {
      var v = $('#otherBrand').value.trim();
      if (v.length < 2) { setErr('brand', 'Bitte geben Sie die Marke ein (mindestens 2 Zeichen).', $('#otherBrand')); return; }
      pickBrand(v, []);
    });
    $('#otherBrand').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('#otherApply').click(); } });

    function pickBrand(b, hsns) {
      state.brand = b;
      state.brandHsns = hsns || [];
      setErr('brand', '');
      $$('.brand-btn', grid).forEach(function (x) { x.setAttribute('aria-pressed', x.dataset.brand === b ? 'true' : 'false'); });
      $('#brandSel').textContent = 'Ausgewählt: ' + b;
    }

    /* Jahr */
    (function () {
      var y = $('#year'), now = new Date().getFullYear();
      var frag = document.createDocumentFragment();
      var o0 = document.createElement('option'); o0.value = ''; o0.textContent = 'Bitte wählen'; frag.appendChild(o0);
      for (var i = now; i >= 1990; i--) {
        var o = document.createElement('option'); o.value = String(i); o.textContent = String(i); frag.appendChild(o);
      }
      var oL = document.createElement('option'); oL.value = 'vor 1990'; oL.textContent = 'Vor 1990'; frag.appendChild(oL);
      y.appendChild(frag);
    })();

    /* ---------- Validierung je Schritt ---------- */
    function validate(n) {
      var firstBad = null, ok = true;
      function bad(id, msg, el) { setErr(id, msg, el); ok = false; if (!firstBad && el) firstBad = el; }
      if (n === 1) {
        if (state.tab === 'hsn') {
          if (!state.hsnVehicle) {
            var h = hsnEl.value, t = tsnEl.value;
            var m = (h.length < 4 || t.length < 3)
              ? 'Bitte geben Sie HSN (4 Ziffern) und TSN (3 Zeichen) ein – oder wechseln Sie zu „Marke wählen“.'
              : 'Diese Kombination wurde nicht gefunden. Bitte prüfen Sie die Eingabe oder wählen Sie die Marke manuell.';
            bad('hsn', m, h.length < 4 ? hsnEl : tsnEl);
            if (h.length === 4) hsnEl.setAttribute('aria-invalid', 'true');
          }
        } else if (!state.brand) {
          bad('brand', 'Bitte wählen Sie eine Marke aus – oder geben Sie unter „Andere Marke“ eine Marke ein.', search);
          showOtherWrap(true);
        }
      }
      if (n === 2) {
        var mo = val('model');
        if (!mo) bad('model', 'Bitte geben Sie das Modell an.', $('#model'));
      }
      if (n === 3) {
        if (!val('year')) bad('year', 'Bitte wählen Sie das Baujahr.', $('#year'));
        var km = val('km').replace(/[.\s]/g, '');
        if (!km) bad('km', 'Bitte geben Sie den Kilometerstand an.', $('#km'));
        else if (!/^\d{1,6}$/.test(km)) bad('km', 'Bitte nur Ziffern eingeben, z. B. 128000.', $('#km'));
        if (!radio('gear')) { bad('gear', 'Bitte wählen Sie das Getriebe.', $('input[name="gear"]')); $('#gearGrid').classList.add('invalid'); }
        if (!radio('fuel')) { bad('fuel', 'Bitte wählen Sie den Kraftstoff.', $('input[name="fuel"]')); $('#fuelGrid').classList.add('invalid'); }
      }
      if (n === 4) {
        var tuv = val('tuv');
        if (tuv && !/^(0[1-9]|1[0-2])\.\d{4}$/.test(tuv)) bad('tuv', 'Bitte das TÜV-Datum im Format MM.YYYY eingeben.', $('#tuv'));
        var price = val('priceSuggestion');
        if (price && !/^\d{1,7}$/.test(price)) bad('priceSuggestion', 'Bitte nur ganze Eurobeträge eingeben, z. B. 4500.', $('#priceSuggestion'));
      }
      if (n === 5) {
        if (!radio('cond')) { bad('cond', 'Bitte wählen Sie den Zustand.', $('input[name="cond"]')); $('#condGrid').classList.add('invalid'); }
      }
      if (n === 6) {
        var nm = val('name');
        if (nm.length < 2) bad('name', 'Bitte geben Sie Ihren Namen an.', $('#name'));
        var em = val('email');
        if (!em) bad('email', 'Bitte geben Sie Ihre E-Mail-Adresse an.', $('#email'));
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(em)) bad('email', 'Bitte prüfen Sie die E-Mail-Adresse (z. B. name@beispiel.de).', $('#email'));
        var ph = val('phone');
        if (ph && !/^[\d\s()+\-\/]{6,20}$/.test(ph)) bad('phone', 'Bitte eine gültige Telefonnummer eingeben (nur Ziffern, + - ( ) /).', $('#phone'));
        var plz = val('plz');
        if (!/^\d{5}$/.test(plz)) bad('plz', 'Bitte eine gültige fünfstellige PLZ eingeben.', $('#plz'));
        if (!$('#consent').checked) bad('consent', 'Bitte stimmen Sie der Datenschutzerklärung zu, damit wir Ihre Anfrage bearbeiten können.', $('#consent'));
      }
      if (!ok && firstBad) firstBad.focus();
      return ok;
    }
    clearOnInput($('#model'), 'model'); clearOnInput($('#year'), 'year'); clearOnInput($('#km'), 'km');
    clearOnInput($('#name'), 'name'); clearOnInput($('#email'), 'email'); clearOnInput($('#phone'), 'phone'); clearOnInput($('#consent'), 'consent');
    clearOnInput($('#tuv'), 'tuv'); clearOnInput($('#priceSuggestion'), 'priceSuggestion'); clearOnInput($('#plz'), 'plz');
    $$('input[name="gear"]').forEach(function (r) { r.addEventListener('change', function () { setErr('gear', ''); $('#gearGrid').classList.remove('invalid'); }); });
    $$('input[name="fuel"]').forEach(function (r) { r.addEventListener('change', function () { setErr('fuel', ''); $('#fuelGrid').classList.remove('invalid'); }); });
    $$('input[name="cond"]').forEach(function (r) { r.addEventListener('change', function () { setErr('cond', ''); $('#condGrid').classList.remove('invalid'); }); });
    $('#km').addEventListener('input', function () { this.value = this.value.replace(/[^\d.\s]/g, ''); });
    $('#tuv').addEventListener('input', function () {
      var digits = this.value.replace(/\D/g, '').slice(0, 6);
      this.value = digits.length > 2 ? digits.slice(0, 2) + '.' + digits.slice(2) : digits;
    });
    $('#priceSuggestion').addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 7); });
    $('#plz').addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 5); });
    $('#fahrbereit').addEventListener('change', function () { $('#fahrbereitText').textContent = this.checked ? 'Ja' : 'Nein'; });
    $('#unfallfrei').addEventListener('change', function () { $('#unfallfreiText').textContent = this.checked ? 'Ja' : 'Nein'; });

    /* ---------- Navigation ---------- */
    function nextOf(n) { return (n === 1 && state.viaHsn) ? 3 : n + 1; }
    function prevOf(n) { return (n === 3 && state.viaHsn) ? 1 : n - 1; }

    function applyStep1() {
      var wasHsn = state.viaHsn;
      if (state.tab === 'hsn') {
        var v = state.hsnVehicle;
        state.viaHsn = true;
        state.brand = v.make_display;
        state.brandHsns = [v.hsn];
        $('#model').value = v.model;
      } else {
        state.viaHsn = false;
        if (wasHsn) { $('#model').value = ''; }
      }
      /* Modell-Vorschläge serverseitig laden (KBA-Modelle der Marke) */
      var dl = $('#modelList'); dl.innerHTML = '';
      $('#step2Sub').textContent = state.brand ? 'Marke: ' + state.brand + '. Tippen Sie das Modell ein oder wählen Sie einen Vorschlag.' : '';
      $('#step3Sub').textContent = state.viaHsn
        ? 'Marke und Modell haben wir aus HSN/TSN übernommen – bitte kurz prüfen.'
        : 'Ein paar Eckdaten genügen für die erste Einschätzung.';
      var hsns = state.brandHsns.join(',');
      if (hsns) {
        jsonFetch(API + 'hsn-tsn.php?action=models&hsn=' + encodeURIComponent(hsns))
          .then(function (d) {
            (d && d.models ? d.models : []).slice(0, 300).forEach(function (m) {
              var o = document.createElement('option'); o.value = m; dl.appendChild(o);
            });
          })
          .catch(function () { /* Vorschläge sind optional */ });
      }
    }

    function show(n, doFocus) {
      step = n;
      for (var i = 1; i <= STEPS; i++) $('#step-' + i).hidden = (i !== n);
      $('#wizCount').textContent = 'Schritt ' + n + ' von ' + STEPS + ': ' + LABELS[n - 1];
      var pb = $('#wizProgress'); pb.setAttribute('aria-valuenow', n); pb.setAttribute('aria-valuetext', 'Schritt ' + n + ' von ' + STEPS + ': ' + LABELS[n - 1]);
      $$('#wizProgress i').forEach(function (li, idx) { li.className = idx + 1 < n ? 'done' : (idx + 1 === n ? 'cur' : ''); });
      $('#backBtn').hidden = n === 1;
      var nb = $('#nextBtn');
      nb.textContent = n === STEPS ? 'Unverbindlich anfragen' : 'Weiter';
      if (n === 7) renderSummary();
      if (doFocus) {
        var h = $('#step-' + n + ' .step-h'); if (h) h.focus({ preventScroll: true });
        var card = $('#wizard'), top = card.getBoundingClientRect().top;
        if (top < 70 || top > window.innerHeight * 0.6) card.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' });
      }
    }
    function go(dir) {
      if (dir > 0) {
        if (!validate(step)) return;
        if (step === 1) applyStep1();
        if (step === STEPS) return submit();
        show(nextOf(step), true);
      } else { show(prevOf(step), true); }
    }
    $('#backBtn').addEventListener('click', function () { go(-1); });
    form.addEventListener('submit', function (e) { e.preventDefault(); go(1); });

    /* ---------- Fotos: Vorschau + clientseitiges Verkleinern ---------- */
    var photoInput = $('#photos'), drop = $('#drop'), prev = $('#previews');
    var MAXN = 5, MAXSRC = 30 * 1024 * 1024, LONG_EDGE = 1600, JPEG_Q = 0.8;

    function decodeImage(file) {
      if (window.createImageBitmap) {
        return createImageBitmap(file, { imageOrientation: 'from-image' });
      }
      return new Promise(function (resolve, reject) {
        var url = URL.createObjectURL(file);
        var img = new Image();
        img.onload = function () { URL.revokeObjectURL(url); resolve(img); };
        img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('decode')); };
        img.src = url;
      });
    }
    function toScaledBlob(file) {
      return decodeImage(file).then(function (bmp) {
        var w = bmp.width || bmp.naturalWidth, h = bmp.height || bmp.naturalHeight;
        if (!w || !h) throw new Error('decode');
        var scale = Math.min(1, LONG_EDGE / Math.max(w, h));
        var cw = Math.max(1, Math.round(w * scale)), ch = Math.max(1, Math.round(h * scale));
        var canvas = document.createElement('canvas');
        canvas.width = cw; canvas.height = ch;
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#FFFFFF'; /* PNG-Transparenz neutral auf weiß flatten */
        ctx.fillRect(0, 0, cw, ch);
        ctx.drawImage(bmp, 0, 0, cw, ch);
        if ('close' in bmp) bmp.close();
        return new Promise(function (resolve, reject) {
          canvas.toBlob(function (blob) {
            if (blob) resolve({ blob: blob, w: cw, h: ch }); else reject(new Error('encode'));
          }, 'image/jpeg', JPEG_Q);
        });
      });
    }

    function addFiles(list) {
      var errs = [];
      var files = Array.prototype.slice.call(list);
      var chain = Promise.resolve();
      files.forEach(function (f) {
        chain = chain.then(function () {
          if (state.photos.length >= MAXN) {
            if (errs.indexOf('Maximal ' + MAXN + ' Fotos möglich.') < 0) errs.push('Maximal ' + MAXN + ' Fotos möglich.');
            return;
          }
          if (f.size > MAXSRC) { errs.push('„' + f.name + '“ ist zu groß (über 30 MB).'); return; }
          return toScaledBlob(f).then(function (r) {
            state.photos.push({
              blob: r.blob,
              name: f.name.replace(/\.[^.]+$/, '') + '.jpg',
              srcName: f.name,
              url: URL.createObjectURL(r.blob)
            });
            renderPhotos();
          }).catch(function () {
            errs.push('„' + f.name + '“ konnte nicht gelesen werden. Bitte JPG, PNG oder WebP verwenden.');
          });
        });
      });
      chain.then(function () { setErr('photos', errs.join(' ')); });
    }
    function renderPhotos() {
      prev.innerHTML = '';
      state.photos.forEach(function (p, i) {
        var li = document.createElement('li');
        var img = document.createElement('img'); img.src = p.url; img.alt = 'Foto ' + (i + 1) + ': ' + p.srcName;
        img.loading = 'lazy'; img.decoding = 'async';
        var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Foto ' + (i + 1) + ' entfernen');
        b.innerHTML = '<svg class="ico" aria-hidden="true"><use href="#i-x"/></svg>';
        b.addEventListener('click', function () {
          URL.revokeObjectURL(p.url); state.photos.splice(i, 1); setErr('photos', ''); renderPhotos();
          (prev.querySelector('button') || $('#pickBtn')).focus();
        });
        li.appendChild(img); li.appendChild(b); prev.appendChild(li);
      });
    }
    $('#pickBtn').addEventListener('click', function () { photoInput.click(); });
    photoInput.addEventListener('change', function () { addFiles(photoInput.files); photoInput.value = ''; });
    ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
    drop.addEventListener('drop', function (e) { if (e.dataTransfer && e.dataTransfer.files) addFiles(e.dataTransfer.files); });

    /* ---------- Zusammenfassung ---------- */
    function renderSummary() {
      var phone = val('phone');
      var tuv = val('tuv');
      var price = val('priceSuggestion');
      var rows = [
        ['Fahrzeug', state.brand + ' ' + val('model') + (state.viaHsn ? ' (HSN ' + hsnEl.value + ' / TSN ' + tsnEl.value + ')' : ''), 1],
        ['Erstzulassung', val('year'), 3],
        ['Kilometerstand', val('km').replace(/[.\s]/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' km', 3],
        ['TÜV', tuv || 'Nicht angegeben', 4],
        ['Fahrbereit', $('#fahrbereit').checked ? 'Ja' : 'Nein', 4],
        ['Unfallfrei', $('#unfallfrei').checked ? 'Ja' : 'Nein', 4],
        ['Preisvorschlag', price ? price.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' €' : 'Nicht angegeben', 4],
        ['Getriebe', radio('gear'), 3],
        ['Kraftstoff', radio('fuel'), 3],
        ['Zustand', radio('cond'), 5],
        ['Anmerkungen', val('notes') || '–', 5],
        ['Fotos', state.photos.length ? state.photos.length + ' ausgewählt' : 'Keine', 5],
        ['Name', val('name'), 6],
        ['E-Mail', val('email'), 6],
        ['Telefon', phone || '–', 6],
        ['PLZ', val('plz'), 6]
      ];
      var dl = $('#summary'); dl.innerHTML = '';
      rows.forEach(function (r) {
        var d = document.createElement('div');
        var dt = document.createElement('dt'); dt.textContent = r[0];
        var dd = document.createElement('dd'); dd.textContent = r[1];
        var b = document.createElement('button'); b.type = 'button'; b.className = 'edit';
        b.textContent = 'Ändern';
        b.setAttribute('aria-label', r[0] + ' ändern');
        var target = (r[2] === 1 && state.viaHsn) ? 1 : r[2];
        b.addEventListener('click', function () { show(target, true); });
        d.appendChild(dt); d.appendChild(dd); d.appendChild(b); dl.appendChild(d);
      });
    }

    /* ---------- Absenden: XHR mit Fortschritt + Wiederholen ---------- */
    var sending = false;
    function setUp(status, isErr) {
      var u = $('#upStatus');
      u.classList.toggle('show', !!status);
      u.classList.toggle('err', !!isErr);
      if (!status) { $('#upBar').style.width = '0'; $('#upText').textContent = ''; }
    }
    function showSendError(msg) {
      var e = $('#sendError');
      e.innerHTML = ERR_ICON + '<span></span> ';
      e.lastChild.textContent = msg;
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'link-btn';
      btn.textContent = 'Erneut senden';
      btn.addEventListener('click', function () { e.classList.remove('show'); submit(); });
      e.appendChild(btn);
      e.classList.add('show');
      e.scrollIntoView({ block: 'nearest', behavior: reduce ? 'auto' : 'smooth' });
    }

    function submit() {
      if (sending) return;
      var nb = $('#nextBtn');
      sending = true;
      nb.disabled = true;
      nb.textContent = 'Wird gesendet …';
      $('#sendError').classList.remove('show');

      ensureToken().then(function () {
        nb.textContent = 'Wird geprüft …';
        setUp(true, false);
        $('#upText').textContent = 'Sicherheitsprüfung …';
        return solvePow();
      }).then(function (nonce) {
        var fd = new FormData();
        fd.append('csrf_token', $('#csrfToken').value);
        var hp = $('#hpField');
        fd.append(hp.name || 'website', hp.value);
        fd.append('pow_nonce', nonce);
        fd.append('sv_start', $('#svStart').value);
        fd.append('via', state.viaHsn ? 'hsn' : (state.tab === 'hsn' ? 'hsn' : 'brand'));
        fd.append('hsn', (state.viaHsn || state.tab === 'hsn') ? hsnEl.value : '');
        fd.append('tsn', (state.viaHsn || state.tab === 'hsn') ? tsnEl.value : '');
        fd.append('make', state.brand);
        fd.append('model', val('model'));
        fd.append('year', val('year'));
        fd.append('km', val('km').replace(/[.\s]/g, ''));
        fd.append('tuv', val('tuv'));
        fd.append('fahrbereit', $('#fahrbereit').checked ? '1' : '0');
        fd.append('unfallfrei', $('#unfallfrei').checked ? '1' : '0');
        fd.append('price_suggestion', val('priceSuggestion'));
        fd.append('gear', radio('gear'));
        fd.append('fuel', radio('fuel'));
        fd.append('cond', radio('cond'));
        fd.append('notes', val('notes'));
        fd.append('name', val('name'));
        fd.append('email', val('email'));
        fd.append('phone', val('phone'));
        fd.append('plz', val('plz'));
        fd.append('consent', $('#consent').checked ? '1' : '0');
        state.photos.forEach(function (p, i) {
          fd.append('photos[]', p.blob, 'foto-' + (i + 1) + '.jpg');
          fd.append('photo_names[]', p.srcName);
        });

        var xhr = new XMLHttpRequest();
        xhr.open('POST', API + 'send.php');
        xhr.timeout = 120000;
        xhr.responseType = 'text';
        setUp(true, false);
        $('#upText').textContent = 'Wird gesendet …';
        xhr.upload.onprogress = function (e) {
          if (e.lengthComputable) {
            var pct = Math.round((e.loaded / e.total) * 100);
            $('#upText').textContent = 'Wird gesendet … ' + pct + ' %';
            $('#upBar').style.width = pct + '%';
          }
        };
        xhr.onload = function () {
          var d = null;
          try { d = JSON.parse(xhr.responseText); } catch (err) { /* kein JSON */ }
          finish(d, xhr.status);
        };
        xhr.onerror = function () { finish(null, 0); };
        xhr.ontimeout = function () { finish(null, 0); };
        xhr.send(fd);
      }).catch(function (e) {
        sending = false;
        nb.disabled = false;
        nb.textContent = step === STEPS ? 'Unverbindlich anfragen' : 'Weiter';
        setUp(false, false);
        showSendError(e && e.message === 'pow'
          ? 'Die Sicherheitsprüfung konnte nicht abgeschlossen werden. Bitte verwenden Sie einen aktuellen Browser und senden Sie erneut.'
          : 'Verbindung zum Server fehlgeschlagen. Ihre Daten bleiben erhalten. Bitte prüfen Sie Ihre Internetverbindung und senden Sie erneut.');
      });

      function finish(d, status) {
        sending = false;
        nb.disabled = false;
        nb.textContent = 'Unverbindlich anfragen';
        setUp(false, false);
        if (d && d.success) {
          /* Erfolg: Token und Rechenaufgabe wurden serverseitig gedreht */
          $('#csrfToken').value = '';
          tokenPromise = null;
          powChallenge = '';
          powDifficulty = 0;
          $('#refNo').textContent = d.ref || 'SV-';
          $('#successMail').textContent = val('email');
          $('#confirmWarn').hidden = !(d && d.confirm_sent === false);
          $('#businessWarn').hidden = !(d && d.biz_sent === false);
          $('#dankeLink').href = d.ref ? 'danke.php?ref=' + encodeURIComponent(d.ref) : 'danke.php';
          $('#wizardMain').hidden = true;
          $('#success').hidden = false;
          $('#successH').focus({ preventScroll: true });
          var card = $('#wizard');
          if (card.getBoundingClientRect().top < 70) card.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' });
          return;
        }
        if (d && d.error === 'csrf') {
          /* Token abgelaufen: neu holen, Nutzer kann einfach erneut senden */
          $('#csrfToken').value = '';
          tokenPromise = null;
          powChallenge = '';
          powDifficulty = 0;
          showSendError('Ihre Sitzung ist abgelaufen. Bitte senden Sie erneut. Ihre Daten sind noch vorhanden.');
          return;
        }
        if (status === 429) {
          showSendError((d && d.error_msg) ? d.error_msg : 'Zu viele Anfragen. Bitte versuchen Sie es in einer Stunde erneut.');
          return;
        }
        if (d && d.error_msg) {
          showSendError(d.error_msg);
          return;
        }
        showSendError('Das Senden ist fehlgeschlagen (Verbindung oder Server). Ihre Daten bleiben erhalten – bitte senden Sie erneut.');
      }
    }

    $('#againBtn').addEventListener('click', function () {
      state.photos.forEach(function (p) { URL.revokeObjectURL(p.url); });
      state = { tab: 'hsn', brand: '', brandHsns: [], hsnVehicle: null, viaHsn: false, photos: [] };
      brandsLoaded = false;
      topBrandsData = null;
      form.reset();
      $('#fahrbereitText').textContent = $('#fahrbereit').checked ? 'Ja' : 'Nein';
      $('#unfallfreiText').textContent = $('#unfallfrei').checked ? 'Ja' : 'Nein';
      renderPhotos(); search.value = '';
      startLogged = false;
      $('#brandSel').innerHTML = '';
      $('#modelList').innerHTML = '';
      showOtherWrap(false);
      $$('.field-error').forEach(function (e) { e.classList.remove('show'); e.innerHTML = ''; });
      $('#sendError').classList.remove('show');
      setTab('hsn', false);
      $('#success').hidden = true; $('#wizardMain').hidden = false; show(1, true);
    });

    /* ---------- Mobile Vollbild-Dialog, Desktop bleibt inline ---------- */
    var wizardModal = $('#wizardModal'), wizardModalBody = $('#wizardModalBody'), wizardHost = $('#wizardDesktopHost');
    var lastWizardTrigger = null;
    function openWizardModal(trigger) {
      if (!wizardModal || !wizardModalBody || !wizardHost || window.innerWidth > 900 || typeof wizardModal.showModal !== 'function') return false;
      lastWizardTrigger = trigger || $('.hero [data-focus-wizard]');
      if (!wizardModal.open) {
        wizardModalBody.appendChild($('#wizard'));
        wizardModal.showModal();
        document.body.classList.add('wizard-modal-open');
      }
      return true;
    }
    if (wizardModal && wizardModalBody && wizardHost) {
      $('#wizardClose').addEventListener('click', function () { wizardModal.close(); });
      wizardModal.addEventListener('close', function () {
        document.body.classList.remove('wizard-modal-open');
        wizardHost.appendChild($('#wizard'));
        if (lastWizardTrigger && lastWizardTrigger.getClientRects().length) lastWizardTrigger.focus({ preventScroll: true });
        else if ($('#menuBtn') && $('#menuBtn').getClientRects().length) $('#menuBtn').focus({ preventScroll: true });
      });
      window.addEventListener('resize', function () {
        if (wizardModal.open && window.innerWidth > 900) wizardModal.close();
      });
    }

    /* ---------- CTA → Wizard fokussieren ---------- */
    $$('[data-focus-wizard]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        closeMenuSafe();
        logStart();
        var modalOpened = openWizardModal(a);
        if (modalOpened) e.preventDefault();
        setTimeout(function () {
          if (!$('#success').hidden) return;
          var t = $('#step-' + step + ' input, #step-' + step + ' select, #step-' + step + ' .tab[aria-selected="true"]');
          if (t) t.focus({ preventScroll: true });
        }, modalOpened ? 80 : (reduce ? 0 : 450));
      });
    });
    function closeMenuSafe() {
      var mb = $('#menuBtn'), mn = $('#mobileNav');
      if (mb && mn) { mn.hidden = true; mb.setAttribute('aria-expanded', 'false'); }
    }

    show(1, false);
    if (window.location.hash === '#anfrage' && window.innerWidth <= 900) {
      logStart();
      if (openWizardModal($('.hero [data-focus-wizard]'))) {
        setTimeout(function () {
          var t = $('#step-' + step + ' input, #step-' + step + ' select, #step-' + step + ' .tab[aria-selected="true"]');
          if (t) t.focus({ preventScroll: true });
        }, 80);
      }
    }
  }

  /* ---------- Kontakt-Popup: gleiche Sitzungs- und Bot-Sicherheit ---------- */
  function initContact() {
    var dialog = $('#contactDialog'), form = $('#contactForm');
    if (!dialog || !form) return;
    var main = $('#contactMain'), success = $('#contactSuccess'), submitBtn = $('#contactSubmit');
    var nameInput = $('#contactName'), emailInput = $('#contactEmail'), messageInput = $('#contactMessage'), consentInput = $('#contactConsent');
    var tokenPromise = null, powChallenge = '', powDifficulty = 0, sending = false, lastTrigger = null;
    var errorFields = { name: ['#e-contactName', nameInput], email: ['#e-contactEmail', emailInput], message: ['#e-contactMessage', messageInput], consent: ['#e-contactConsent', consentInput] };

    function setFieldError(field, message) {
      var target = errorFields[field];
      if (!target) return;
      var el = $(target[0]);
      el.textContent = message || '';
      el.classList.toggle('show', !!message);
      if (message) target[1].setAttribute('aria-invalid', 'true'); else target[1].removeAttribute('aria-invalid');
    }
    function clearErrors() {
      Object.keys(errorFields).forEach(function (field) { setFieldError(field, ''); });
      $('#contactError').classList.remove('show');
      $('#contactError').textContent = '';
    }
    function showError(message) {
      var el = $('#contactError');
      el.textContent = message;
      el.classList.add('show');
    }
    function resetToken() {
      $('#contactCsrf').value = '';
      tokenPromise = null;
      powChallenge = '';
      powDifficulty = 0;
    }
    function ensureToken() {
      if ($('#contactCsrf').value) return Promise.resolve($('#contactCsrf').value);
      if (!tokenPromise) {
        tokenPromise = jsonFetch(API + 'token.php').then(function (d) {
          if (!d || !d.token || !d.challenge || !d.hp_name || !d.difficulty) throw new Error('kein Token');
          $('#contactCsrf').value = d.token;
          $('#contactHp').name = d.hp_name;
          powChallenge = d.challenge;
          powDifficulty = Number(d.difficulty);
          return d.token;
        }).catch(function (e) { tokenPromise = null; throw e; });
      }
      return tokenPromise;
    }
    function hasLeadingZeroBits(buffer, difficulty) {
      var bytes = new Uint8Array(buffer);
      for (var bit = 0; bit < difficulty; bit++) {
        if (bytes[bit >> 3] & (1 << (7 - (bit & 7)))) return false;
      }
      return true;
    }
    function solvePow() {
      if (!window.crypto || !window.crypto.subtle || !window.TextEncoder || !powChallenge || powDifficulty < 1) return Promise.reject(new Error('pow'));
      var encoder = new TextEncoder(), nonce = 0;
      function next() {
        if (nonce > 20000000) return Promise.reject(new Error('pow'));
        var candidate = String(nonce++);
        return window.crypto.subtle.digest('SHA-256', encoder.encode(powChallenge + ':' + candidate)).then(function (buffer) {
          if (hasLeadingZeroBits(buffer, powDifficulty)) return candidate;
          if (nonce % 250 === 0) return new Promise(function (resolve) { setTimeout(resolve, 0); }).then(next);
          return next();
        });
      }
      return next();
    }
    function openDialog(trigger) {
      if (typeof dialog.showModal !== 'function') return false;
      lastTrigger = trigger;
      if (!success.hidden) {
        success.hidden = true;
        main.hidden = false;
        $('#contactConfirmWarn').hidden = true;
      }
      if (!$('#contactStart').value) $('#contactStart').value = String(Date.now());
      if (!dialog.open) {
        dialog.showModal();
        document.body.classList.add('contact-modal-open');
      }
      ensureToken().catch(function () { /* Beim Absenden erneut versuchen. */ });
      setTimeout(function () { nameInput.focus({ preventScroll: true }); }, 50);
      return true;
    }
    $$('[data-contact-open]').forEach(function (trigger) {
      trigger.addEventListener('click', function (e) {
        if (!openDialog(trigger)) return;
        e.preventDefault();
        var mb = $('#menuBtn'), mn = $('#mobileNav');
        if (mb && mn) { mn.hidden = true; mb.setAttribute('aria-expanded', 'false'); }
      });
    });
    $('#contactClose').addEventListener('click', function () { dialog.close(); });
    $('#contactDone').addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('close', function () {
      document.body.classList.remove('contact-modal-open');
      if (lastTrigger && lastTrigger.getClientRects().length) lastTrigger.focus({ preventScroll: true });
    });
    form.addEventListener('input', function (e) {
      var field = e.target.name;
      if (errorFields[field]) setFieldError(field, '');
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (sending) return;
      clearErrors();
      var firstInvalid = null;
      if (nameInput.value.trim().length < 2) { setFieldError('name', 'Bitte geben Sie Ihren Namen an.'); firstInvalid = firstInvalid || nameInput; }
      if (!emailInput.value.trim() || !emailInput.validity.valid) { setFieldError('email', 'Bitte eine gültige E-Mail-Adresse angeben.'); firstInvalid = firstInvalid || emailInput; }
      if (messageInput.value.trim().length < 10) { setFieldError('message', 'Bitte schreiben Sie eine Nachricht mit mindestens 10 Zeichen.'); firstInvalid = firstInvalid || messageInput; }
      if (!consentInput.checked) { setFieldError('consent', 'Bitte stimmen Sie der Datenschutzerklärung zu.'); firstInvalid = firstInvalid || consentInput; }
      if (firstInvalid) { firstInvalid.focus(); return; }

      sending = true;
      submitBtn.disabled = true;
      submitBtn.textContent = 'Wird geprüft …';
      $('#contactStatus').textContent = 'Sicherheitsprüfung …';
      if (!$('#contactStart').value) $('#contactStart').value = String(Date.now());
      ensureToken().then(solvePow).then(function (nonce) {
        var fd = new FormData();
        fd.append('form_type', 'contact');
        fd.append('csrf_token', $('#contactCsrf').value);
        var hp = $('#contactHp');
        fd.append(hp.name || 'website', hp.value);
        fd.append('pow_nonce', nonce);
        fd.append('sv_start', $('#contactStart').value);
        fd.append('name', nameInput.value.trim());
        fd.append('email', emailInput.value.trim());
        fd.append('message', messageInput.value);
        fd.append('consent', consentInput.checked ? '1' : '0');
        submitBtn.textContent = 'Wird gesendet …';
        $('#contactStatus').textContent = 'Wird gesendet …';
        return fetch(API + 'send.php', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
      }).then(function (response) {
        return response.text().then(function (raw) {
          var data = null;
          try { data = JSON.parse(raw); } catch (err) { /* kein JSON */ }
          return { data: data, status: response.status };
        });
      }).then(function (result) {
        var d = result.data;
        sending = false;
        submitBtn.disabled = false;
        submitBtn.textContent = 'Nachricht senden';
        $('#contactStatus').textContent = '';
        if (d && d.success) {
          resetToken();
          $('#contactRef').textContent = d.ref || 'SV-';
          $('#contactConfirmWarn').hidden = d.confirm_sent !== false;
          main.hidden = true;
          success.hidden = false;
          form.reset();
          $('#contactStart').value = '';
          $('#contactSuccessH').focus({ preventScroll: true });
          return;
        }
        if (d && d.error === 'csrf') resetToken();
        if (d && d.field) setFieldError(d.field, d.error_msg || 'Bitte prüfen Sie Ihre Eingabe.');
        showError(d && d.error_msg ? d.error_msg : 'Das Senden ist fehlgeschlagen. Bitte versuchen Sie es erneut.');
      }).catch(function (err) {
        sending = false;
        submitBtn.disabled = false;
        submitBtn.textContent = 'Nachricht senden';
        $('#contactStatus').textContent = '';
        showError(err && err.message === 'pow' ? 'Die Sicherheitsprüfung konnte nicht abgeschlossen werden. Bitte verwenden Sie einen aktuellen Browser.' : 'Verbindung zum Server fehlgeschlagen. Ihre Nachricht bleibt erhalten. Bitte versuchen Sie es erneut.');
      });
    });
  }

  /* ---------- Start ---------- */
  initMenu();
  initHeader();
  initDialogs();
  initCookie();
  initYear();
  initWizard();
  initContact();
})();
