(function () {
    var akar = document.documentElement;

    function baca(kunci) {
        try { return localStorage.getItem(kunci); } catch (e) { return null; }
    }
    function simpan(kunci, nilai) {
        try { localStorage.setItem(kunci, nilai); } catch (e) { }
    }
    function pakaiTema(tema) {
        if (tema === 'terang' || tema === 'gelap') akar.setAttribute('data-tema', tema);
        else akar.removeAttribute('data-tema');
    }

    pakaiTema(baca('tema'));
    var menu = baca('menu_akademik');
    if (menu === 'kecil' || (menu === null && window.innerWidth < 800)) akar.classList.add('sb-kecil');

    document.addEventListener('DOMContentLoaded', function () {

        document.getElementById('tombolMenu').addEventListener('click', function () {
            var kecil = akar.classList.toggle('sb-kecil');
            simpan('menu_akademik', kecil ? 'kecil' : 'besar');
        });

        var tombol = document.getElementById('tombolProfil');
        var kotak = document.getElementById('menuProfil');

        function aturProfil(buka) {
            kotak.hidden = !buka;
            tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        }
        tombol.addEventListener('click', function (ev) {
            ev.stopPropagation();
            aturProfil(kotak.hidden);
        });
        kotak.addEventListener('click', function (ev) { ev.stopPropagation(); });
        document.addEventListener('click', function () { aturProfil(false); });
        document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') aturProfil(false); });

        var tombolTema = document.querySelectorAll('.pilih-tema button');
        function tandaiTema() {
            var sekarang = akar.getAttribute('data-tema') || 'perangkat';
            tombolTema.forEach(function (b) {
                b.setAttribute('aria-pressed', b.dataset.tema === sekarang ? 'true' : 'false');
            });
        }
        tombolTema.forEach(function (b) {
            b.addEventListener('click', function () {
                simpan('tema', b.dataset.tema);
                pakaiTema(b.dataset.tema);
                tandaiTema();
            });
        });
        tandaiTema();

        document.querySelectorAll('form[data-konfirmasi]').forEach(function (f) {
            f.addEventListener('submit', function (ev) {
                if (!window.confirm(f.dataset.konfirmasi)) ev.preventDefault();
            });
        });

        var peran = document.getElementById('pilihPeran');
        if (peran) {
            var aturIsian = function () {
                document.querySelectorAll('[data-untuk]').forEach(function (el) {
                    var tampil = el.dataset.untuk === peran.value;
                    el.hidden = !tampil;
                    var kolom = el.querySelector('input, select');
                    if (kolom) kolom.required = tampil;
                });
            };
            peran.addEventListener('change', aturIsian);
            aturIsian();
        }
    });
})();
