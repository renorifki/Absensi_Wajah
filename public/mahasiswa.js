(function () {
  'use strict';

  var KUNCI_TEMA = 'dx-tema';
  var KUNCI_SISI = 'dx-sisi';

  var html  = document.documentElement;
  var mobil = window.matchMedia('(max-width: 900px)');

  function $(sel, ctx)  { return (ctx || document).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

  function baca(kunci) {
    try { return window.localStorage.getItem(kunci); } catch (e) { return null; }
  }
  function simpan(kunci, nilai) {
    try {
      if (nilai === null) { window.localStorage.removeItem(kunci); }
      else { window.localStorage.setItem(kunci, nilai); }
    } catch (e) {   }
  }
  function dengarkanMedia(mq, fn) {
    if (mq.addEventListener) { mq.addEventListener('change', fn); }
    else if (mq.addListener) { mq.addListener(fn); }
  }

  var tombolTema = $$('.dx-tema [data-tema]');

  function tandaiTema(pilihan) {
    tombolTema.forEach(function (b) {
      b.setAttribute('aria-pressed', String(b.getAttribute('data-tema') === pilihan));
    });
  }

  function terapkanTema(pilihan) {
    if (pilihan === 'terang' || pilihan === 'gelap') {
      html.setAttribute('data-tema', pilihan);
      simpan(KUNCI_TEMA, pilihan);
    } else {
      pilihan = 'perangkat';
      html.removeAttribute('data-tema');
      simpan(KUNCI_TEMA, null);
    }
    tandaiTema(pilihan);
  }

  var temaAwal = baca(KUNCI_TEMA);
  tandaiTema(temaAwal === 'terang' || temaAwal === 'gelap' ? temaAwal : 'perangkat');

  tombolTema.forEach(function (b) {
    b.addEventListener('click', function () { terapkanTema(b.getAttribute('data-tema')); });
  });

  var sisi       = $('.dx-side');
  var tombolSisi = document.getElementById('dx-toggle');
  var barAtas    = $('.dx-top');
  var burger     = null;

  if (sisi && !sisi.id) { sisi.id = 'dx-side'; }

  var scrim = document.createElement('div');
  scrim.className = 'dx-scrim';
  document.body.appendChild(scrim);

  if (barAtas) {
    burger = document.createElement('button');
    burger.type = 'button';
    burger.className = 'dx-burger';
    burger.setAttribute('aria-label', 'Buka menu');
    burger.setAttribute('aria-expanded', 'false');
    if (sisi) { burger.setAttribute('aria-controls', sisi.id); }
    burger.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>';
    barAtas.insertBefore(burger, barAtas.firstChild);
  }

  function menuTerbuka() { return html.getAttribute('data-menu') === 'buka'; }
  function sisiCiut()    { return html.getAttribute('data-sisi') === 'ciut'; }

  function perbaruiTombol() {
    if (tombolSisi) {
      if (mobil.matches) {
        tombolSisi.setAttribute('aria-label', 'Tutup menu');
        tombolSisi.setAttribute('aria-expanded', String(menuTerbuka()));
      } else {
        tombolSisi.setAttribute('aria-label', sisiCiut() ? 'Perbesar menu' : 'Perkecil menu');
        tombolSisi.setAttribute('aria-expanded', String(!sisiCiut()));
      }
    }
    if (burger) { burger.setAttribute('aria-expanded', String(menuTerbuka())); }
  }

  function bukaMenu() {
    html.setAttribute('data-menu', 'buka');
    perbaruiTombol();
    var pertama = sisi && $('.dx-item', sisi);
    if (pertama && pertama.focus) { pertama.focus(); }
  }

  function tutupMenu(balikFokus) {
    if (!menuTerbuka()) { return; }
    html.removeAttribute('data-menu');
    perbaruiTombol();
    if (balikFokus && burger) { burger.focus(); }
  }

  if (tombolSisi) {
    tombolSisi.addEventListener('click', function () {
      if (mobil.matches) {
        tutupMenu(true);
        return;
      }
      if (sisiCiut()) {
        html.removeAttribute('data-sisi');
        simpan(KUNCI_SISI, null);
      } else {
        html.setAttribute('data-sisi', 'ciut');
        simpan(KUNCI_SISI, 'ciut');
      }
      sembunyikanTip();
      perbaruiTombol();
    });
  }

  if (burger) { burger.addEventListener('click', bukaMenu); }
  scrim.addEventListener('click', function () { tutupMenu(true); });

  if (sisi) {
    sisi.addEventListener('click', function (ev) {
      var tautan = ev.target.closest ? ev.target.closest('a.dx-item') : null;
      if (tautan && mobil.matches) { tutupMenu(false); }
    });
  }

  dengarkanMedia(mobil, function () {
    if (!mobil.matches) { html.removeAttribute('data-menu'); }
    sembunyikanTip();
    perbaruiTombol();
  });

  var akun = $('.dx-akun');

  if (akun) {
    document.addEventListener('click', function (ev) {
      if (akun.open && !akun.contains(ev.target)) { akun.open = false; }
    });
    akun.addEventListener('click', function (ev) {
      var tautan = ev.target.closest ? ev.target.closest('a') : null;
      if (tautan) { akun.open = false; }
    });
  }

  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape' && ev.key !== 'Esc') { return; }
    if (akun && akun.open) {
      akun.open = false;
      var ringkasan = $('summary', akun);
      if (ringkasan) { ringkasan.focus(); }
    }
    tutupMenu(true);
  });

  var tip = document.createElement('div');
  tip.className = 'dx-tip';
  tip.setAttribute('role', 'tooltip');
  document.body.appendChild(tip);

  function sembunyikanTip() { tip.classList.remove('tampil'); }

  function tampilkanTip(el) {
    if (mobil.matches || !sisiCiut()) { return; }
    var teks = el.getAttribute('data-tip');
    if (!teks) { return; }
    var r = el.getBoundingClientRect();
    tip.textContent = teks;
    tip.style.left = (r.right + 12) + 'px';
    tip.style.top  = (r.top + r.height / 2) + 'px';
    tip.classList.add('tampil');
  }

  $$('.dx-item[data-tip]').forEach(function (el) {
    el.addEventListener('mouseenter', function () { tampilkanTip(el); });
    el.addEventListener('focus',      function () { tampilkanTip(el); });
    el.addEventListener('mouseleave', sembunyikanTip);
    el.addEventListener('blur',       sembunyikanTip);
  });
  if (sisi) { sisi.addEventListener('scroll', sembunyikanTip); }

  var kelompok = $('.dx-group');
  var anak     = $('.dx-subs');

  if (kelompok && anak) {
    kelompok.classList.add('dx-group-aktif');
    kelompok.setAttribute('role', 'button');
    kelompok.setAttribute('tabindex', '0');
    kelompok.setAttribute('aria-expanded', 'true');

    var lipat = function () {
      var terbuka = kelompok.getAttribute('aria-expanded') === 'true';
      kelompok.setAttribute('aria-expanded', String(!terbuka));
      anak.hidden = terbuka;
    };

    kelompok.addEventListener('click', lipat);
    kelompok.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' || ev.key === ' ') {
        ev.preventDefault();
        lipat();
      }
    });
  }

  var formKonten = $$('form').filter(function (f) { return !f.closest('.dx-drop'); });

  formKonten.forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (f.getAttribute('data-terkirim') === '1') {
        ev.preventDefault();
        return;
      }
      var tombol = f.querySelector('button[type="submit"]');
      f.setAttribute('data-terkirim', '1');
      if (tombol) {
        tombol.setAttribute('data-teks-asli', tombol.textContent);
        tombol.textContent = 'Mengirim...';
        setTimeout(function () { tombol.disabled = true; }, 0);
      }
    });
  });

  window.addEventListener('pageshow', function (ev) {
    if (!ev.persisted) { return; }
    formKonten.forEach(function (f) {
      f.removeAttribute('data-terkirim');
      var tombol = f.querySelector('button[type="submit"]');
      if (tombol) {
        tombol.disabled = false;
        var asli = tombol.getAttribute('data-teks-asli');
        if (asli) { tombol.textContent = asli; }
      }
    });
  });

  var keterangan = document.getElementById('f-ket');

  if (keterangan) {
    var batas  = keterangan.maxLength > 0 ? keterangan.maxLength : 300;
    var hitung = document.createElement('div');
    hitung.className = 'fx-hitung';
    keterangan.parentNode.appendChild(hitung);

    var perbaruiHitung = function () {
      hitung.textContent = keterangan.value.length + ' / ' + batas;
    };
    keterangan.addEventListener('input', perbaruiHitung);
    perbaruiHitung();
  }

  perbaruiTombol();
})();
