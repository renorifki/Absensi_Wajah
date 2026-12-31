<?php

const TAMPILAN_ROLE = [
    'mahasiswa' => ['label' => 'NIM Mahasiswa',  'type' => 'text',  'placeholder' => 'Contoh: 2506106',     'mode' => 'numeric'],
    'dosen'     => ['label' => 'Email Dosen',    'type' => 'email', 'placeholder' => 'email@kampus.ac.id',  'mode' => 'email'],
    'akademik'  => ['label' => 'Email Akademik', 'type' => 'email', 'placeholder' => 'email@kampus.ac.id',  'mode' => 'email'],
];

const NAMA_ROLE = [
    'mahasiswa' => 'Mahasiswa',
    'dosen'     => 'Dosen',
    'akademik'  => 'Akademik',
];

$tampil   = TAMPILAN_ROLE[$roleDipilih];
$versiCss = (int)@filemtime(__DIR__ . '/../../public/login.css');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="dark">
<meta name="theme-color" content="#0f0f10">
<title>Login - Sistem Presensi Biometrik Kampus</title>
<link rel="stylesheet" href="../../public/login.css?v=<?= $versiCss ?>">
</head>
<body class="login">

<header class="topbar">
    <a class="brand" href="../view/index.php">
        <span class="brand-ikon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><path d="M9 9h.01"/><path d="M15 9h.01"/></svg>
        </span>
        <span class="brand-teks">
            <strong>Absensi Wajah</strong>
            <small>Sistem Presensi Biometrik Kampus</small>
        </span>
    </a>
    <nav class="topnav" aria-label="Navigasi utama">
        <a href="../view/index.php">Beranda</a>
        <a href="AbsensiController.php">Absensi Wajah</a>
    </nav>
</header>

<main class="panggung">
    <section class="kartu<?= $error !== '' ? ' ada-error' : '' ?>" aria-labelledby="judulLogin">

        <div class="kartu-kepala">
            <span class="pindai" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><path d="M9 9h.01"/><path d="M15 9h.01"/></svg>
                <i class="garis-pindai"></i>
            </span>
            <h1 id="judulLogin">Login</h1>
            <p>Masuk untuk mengelola presensi wajah Anda.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="pesan galat" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" id="formLogin" novalidate>
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

            <fieldset class="bidang">
                <legend>Login sebagai</legend>
                <div class="segmen">
                    <?php foreach (NAMA_ROLE as $nilai => $teks): ?>
                        <input type="radio" name="role" id="role-<?= e($nilai) ?>" value="<?= e($nilai) ?>" <?= $roleDipilih === $nilai ? 'checked' : '' ?>>
                        <label for="role-<?= e($nilai) ?>"><?= e($teks) ?></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <div class="bidang">
                <label for="identifier" id="labelIdentifier"><?= e($tampil['label']) ?></label>
                <input
                    type="<?= e($tampil['type']) ?>"
                    name="identifier"
                    id="identifier"
                    required
                    value="<?= e($identifier) ?>"
                    placeholder="<?= e($tampil['placeholder']) ?>"
                    inputmode="<?= e($tampil['mode']) ?>"
                    autocomplete="username"
                    <?= $identifier === '' ? 'autofocus' : '' ?>>
            </div>

            <div class="bidang">
                <label for="password">Password</label>
                <div class="input-bungkus">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        required
                        placeholder="Password akun Anda"
                        autocomplete="current-password"
                        <?= $identifier !== '' ? 'autofocus' : '' ?>>
                    <button type="button" class="mata" id="tombolMata" aria-label="Tampilkan password" aria-pressed="false">
                        <svg class="ikon-tampil" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="ikon-sembunyi" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-6.4 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.1 9.1 0 0 1 12 4c6.4 0 10 7 10 7a18.6 18.6 0 0 1-2.16 3.19"/><path d="M1 1l22 22"/></svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="tombol" id="tombolLogin">
                <span class="putar" aria-hidden="true"></span>
                <span class="tombol-teks">Login</span>
            </button>
        </form>

        <p class="catatan">Login dulu, lalu daftarkan wajah di dashboard Anda.</p>
        <a class="kembali" href="../view/index.php">&larr; Kembali ke Beranda</a>
    </section>
</main>

<script>
(function () {
    var TAMPILAN = <?= json_encode(TAMPILAN_ROLE, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

    var form     = document.getElementById('formLogin');
    var label    = document.getElementById('labelIdentifier');
    var idInput  = document.getElementById('identifier');
    var sandi    = document.getElementById('password');
    var mata     = document.getElementById('tombolMata');
    var tombol   = document.getElementById('tombolLogin');
    var teksTmbl = tombol.querySelector('.tombol-teks');

    function sesuaikan(role) {
        var t = TAMPILAN[role];
        if (!t) { return; }
        label.textContent       = t.label;
        idInput.type            = t.type;
        idInput.placeholder     = t.placeholder;
        idInput.inputMode       = t.mode;
    }

    form.querySelectorAll('input[name="role"]').forEach(function (r) {
        r.addEventListener('change', function () { sesuaikan(r.value); });
    });
    var terpilih = form.querySelector('input[name="role"]:checked');
    if (terpilih) { sesuaikan(terpilih.value); }

    mata.addEventListener('click', function () {
        var tampil = sandi.type === 'password';
        sandi.type = tampil ? 'text' : 'password';
        mata.setAttribute('aria-pressed', String(tampil));
        mata.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
    });

    form.addEventListener('submit', function (ev) {
        if (!form.checkValidity()) {
            ev.preventDefault();
            form.reportValidity();
            return;
        }
        tombol.classList.add('memuat');
        teksTmbl.textContent = 'Memproses';
        setTimeout(function () { tombol.disabled = true; }, 0);
    });

    window.addEventListener('pageshow', function (ev) {
        if (ev.persisted) {
            tombol.disabled = false;
            tombol.classList.remove('memuat');
            teksTmbl.textContent = 'Login';
        }
    });
})();
</script>
</body>
</html>
