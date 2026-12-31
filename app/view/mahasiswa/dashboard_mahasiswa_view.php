<?php
if (!defined('DASHBOARD_OK')) { header('Location: ../../controller/dashboard.php'); exit; }

function tglIndo($v): string {
    $t = $v ? strtotime((string)$v) : false;
    return $t ? e(date('d-m-Y', $t)) : '-';
}

function badgeMhs($status): string {
    $s = strtolower(trim((string)$status));
    $peta = [
        'hadir' => 'ok', 'disetujui' => 'ok',
        'izin' => 'warn', 'sakit' => 'warn',
        'alpha' => 'bad', 'ditolak' => 'bad',
        'menunggu' => 'info',
    ];
    $kelas = $peta[$s] ?? 'info';
    return '<span class="bdg bdg-' . $kelas . '">' . e($s !== '' ? ucfirst($s) : '-') . '</span>';
}

function badgeWajah(bool $sudah): string {
    return $sudah
        ? '<span class="bdg bdg-ok">Sudah terdaftar</span>'
        : '<span class="bdg bdg-bad">Belum terdaftar</span>';
}

$ix = [
    'home'    => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/>',
    'wajah'   => '<path d="M3 8V6a2 2 0 0 1 2-2h2"/><path d="M17 4h2a2 2 0 0 1 2 2v2"/><path d="M21 16v2a2 2 0 0 1-2 2h-2"/><path d="M7 20H5a2 2 0 0 1-2-2v-2"/><path d="M9 10h.01"/><path d="M15 10h.01"/><path d="M9.5 15a3.5 3.5 0 0 0 5 0"/>',
    'berkas'  => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6"/><path d="M9 17h6"/>',
    'surat'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    'buku'    => '<path d="M2 5.5A1.5 1.5 0 0 1 3.5 4H9a3 3 0 0 1 3 3v13a2 2 0 0 0-2-2H3.5A1.5 1.5 0 0 1 2 16.5z"/><path d="M22 5.5A1.5 1.5 0 0 0 20.5 4H15a3 3 0 0 0-3 3v13a2 2 0 0 1 2-2h6.5a1.5 1.5 0 0 0 1.5-1.5z"/>',
    'panel'   => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/>',
    'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/>',
    'keluar'  => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    'terang'  => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'gelap'   => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'monitor' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
];

$menu = [
    ['dashboard.php',              'home',   'Dashboard',              '',      false],
    ['dashboard.php?menu=wajah',   'wajah',  'Mendaftarkan Wajah',     'wajah', $wajahBelum],
    ['dashboard.php?menu=hasil',   'berkas', 'Melihat Hasil Absensi',  'hasil', false],
    ['dashboard.php?menu=izin',    'surat',  'Pengajuan Izin',         'izin',  false],
];

$inisial = $namaUser !== '' ? mb_strtoupper(mb_substr($namaUser, 0, 1, 'UTF-8'), 'UTF-8') : '?';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Dashboard Mahasiswa</title>
<script>
(function () {
    try {
        var d = document.documentElement;
        var t = localStorage.getItem('dx-tema');
        if (t === 'terang' || t === 'gelap') { d.setAttribute('data-tema', t); }
        if (localStorage.getItem('dx-sisi') === 'ciut') { d.setAttribute('data-sisi', 'ciut'); }
    } catch (e) {}
})();
</script>
<?php if ($tampilKamera): ?>
<link rel="stylesheet" href="<?= e($asset['css_wajah']) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e($asset['css']) ?>">
<script src="<?= e($asset['js']) ?>" defer></script>
</head>
<body class="dx">

<div class="dx-app">

<aside class="dx-side" id="dx-side">
    <div class="dx-head">
        <div class="dx-logo"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ix['wajah'] ?></svg></div>
        <div class="dx-brand">Absensi Wajah<small>Dashboard Mahasiswa</small></div>
        <button type="button" class="dx-toggle" id="dx-toggle" aria-label="Perkecil menu" aria-expanded="true">
            <svg viewBox="0 0 24 24" aria-hidden="true"><?= $ix['panel'] ?></svg>
        </button>
    </div>

    <nav class="dx-nav" aria-label="Menu utama">
        <?php foreach ($menu as [$href, $ik, $label, $kunci, $tanda]): ?>
            <?php $aktif = ($kunci === $menuAktif); ?>
            <a class="dx-item<?= $aktif ? ' active' : '' ?>" href="<?= e($href) ?>" data-tip="<?= e($label) ?>"<?= $aktif ? ' aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><?= $ix[$ik] ?></svg>
                <span class="dx-label"><?= e($label) ?></span>
                <?php if ($tanda): ?><span class="dx-badge" aria-label="Belum terdaftar">!</span><?php endif; ?>
            </a>
        <?php endforeach; ?>

        <?php if ($kelasDiikuti): ?>
            <div class="dx-sep"></div>
            <div class="dx-item dx-group" data-tip="Mata kuliah saya">
                <svg viewBox="0 0 24 24" aria-hidden="true"><?= $ix['buku'] ?></svg>
                <span class="dx-label">Mata kuliah saya</span>
            </div>
            <div class="dx-subs">
                <?php foreach ($kelasDiikuti as $kls): ?>
                    <div class="dx-item dx-sub" title="<?= e($kls['nama_matkul']) ?>"><span class="dx-label"><?= e($kls['nama_matkul']) ?></span></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </nav>
</aside>

<div class="dx-content">
    <header class="dx-top">
        <details class="dx-akun">
            <summary aria-label="Menu akun"><span class="dx-avatar"><?= e($inisial) ?></span></summary>
            <div class="dx-drop">
                <div class="dx-drop-head">
                    <span class="dx-avatar"><?= e($inisial) ?></span>
                    <div>
                        <b><?= e($namaUser) ?></b>
                        <small>Mahasiswa &middot; NIM <?= e($user['id']) ?></small>
                    </div>
                </div>

                <div class="dx-drop-bagian">
                    <a class="dx-drop-item" href="dashboard.php?menu=profil">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><?= $ix['user'] ?></svg>Profil
                    </a>
                    <a class="dx-drop-item dx-keluar" href="<?= e($urlLogout) ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><?= $ix['keluar'] ?></svg>Keluar
                    </a>
                </div>

                <div class="dx-drop-bagian">
                    <div class="dx-tema" role="group" aria-label="Tema tampilan">
                        <button type="button" data-tema="perangkat" aria-pressed="true" aria-label="Ikut perangkat" title="Ikut perangkat">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><?= $ix['monitor'] ?></svg>
                        </button>
                        <button type="button" data-tema="terang" aria-pressed="false" aria-label="Terang" title="Terang">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><?= $ix['terang'] ?></svg>
                        </button>
                        <button type="button" data-tema="gelap" aria-pressed="false" aria-label="Gelap" title="Gelap">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><?= $ix['gelap'] ?></svg>
                        </button>
                    </div>
                </div>
            </div>
        </details>
    </header>

<main class="dx-main">
    <h1>Selamat datang, <?= e($namaUser) ?></h1>
    <p class="sub">Anda masuk sebagai <b>Mahasiswa</b>.</p>
    <?php if ($dbError): ?><div class="msg err"><?= e($dbError) ?></div><?php endif; ?>
    <?php if ($flash): ?><div class="msg <?= e($flash['tipe']) ?>"><?= e($flash['pesan']) ?></div><?php endif; ?>

<?php if ($menuAktif === 'wajah'): ?>

    <?php if ($errDaftar && !$profil): ?>
        <div class="msg err"><?= e($errDaftar) ?></div>
    <?php endif; ?>

    <?php if ($profil): ?>
    <section class="panel">
        <h2>Mendaftarkan Wajah</h2>
        <dl class="info">
            <dt>NIM</dt><dd><?= e($profil['nim_mahasiswa']) ?></dd>
            <dt>Fakultas</dt><dd><?= e($profil['nama_fakultas'] ?? '-') ?></dd>
            <dt>Program Studi</dt><dd><?= e($profil['nama_prodi'] ?? '-') ?></dd>
            <dt>Status Wajah</dt><dd><?= badgeWajah(!empty($profil['sudah_wajah'])) ?></dd>
        </dl>
        <?php if ($errDaftar): ?>
            <div class="msg err"><?= e($errDaftar) ?></div>
        <?php endif; ?>
        <?php if (empty($profil['sudah_wajah'])): ?>
            <div class="msg warn" id="petunjukDaftar">
                Daftarkan wajah Anda agar bisa presensi lewat pemindai wajah. Pastikan hanya wajah Anda yang terlihat,
                pencahayaan cukup, dan tidak memakai masker atau kacamata gelap. Ikuti lima pose yang diminta.
            </div>

            <div id="panelScan" class="dx-kamera" style="margin-top:14px;">
                <?php
                $nama   = $namaUser;
                $nimStr = (string)$profil['nim_mahasiswa'];
                require $fileKamera;
                ?>
                <div id="catatan" class="msg" hidden></div>
            </div>

            <div id="panelHasil" hidden style="margin-top:14px;">
                <div class="msg ok"><b>Wajah berhasil didaftarkan.</b> Sekarang Anda bisa presensi lewat pemindai wajah di kelas.</div>
                <p style="margin:14px 0 0;">Halaman akan dimuat ulang sebentar lagi. <a href="dashboard.php?menu=wajah">Muat ulang sekarang</a></p>
            </div>
        <?php else: ?>
            <p style="margin:16px 0 0;">Wajah Anda sudah terdaftar. Hubungi akademik jika perlu mengganti wajah.</p>
        <?php endif; ?>
    </section>
    <?php endif; ?>

<?php elseif ($menuAktif === 'hasil'): ?>

    <section class="panel">
        <h2>Ringkasan Kehadiran</h2>
        <div class="stat-grid">
            <div class="stat"><b><?= (int)$hitung['hadir'] ?></b>Hadir</div>
            <div class="stat"><b><?= (int)$hitung['izin'] ?></b>Izin</div>
            <div class="stat"><b><?= (int)$hitung['sakit'] ?></b>Sakit</div>
            <div class="stat"><b><?= (int)$hitung['alpha'] ?></b>Alpha</div>
        </div>
        <?php if ($hariIni): ?>
            <div class="msg ok">
                <b>Presensi hari ini sudah tercatat:</b>
                <?php foreach ($hariIni as $h): ?>
                    <br>&bull; <?= e($h['nama_matkul'] ?? '-') ?> &ndash; <?= e(ucfirst((string)$h['status_kehadiran'])) ?> (pukul <?= e($h['jam']) ?>)
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Riwayat Kehadiran</h2>
        <?php if (!$riwayat): ?>
            <p class="empty">Belum ada data kehadiran.</p>
        <?php else: ?>
            <div class="wrap-x">
            <table class="tbl">
                <tr><th>Tanggal Pertemuan</th><th>Mata Kuliah</th><th>Waktu Hadir</th><th>Status</th></tr>
                <?php foreach ($riwayat as $r): ?>
                <tr>
                    <td><?= tglIndo($r['tanggal_pertemuan']) ?></td>
                    <td><?= e($r['nama_matkul'] ?? '-') ?></td>
                    <td><?= e(fmtWaktu($r['waktu_hadir'])) ?></td>
                    <td><?= badgeMhs($r['status_kehadiran']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($menuAktif === 'izin'): ?>

    <section class="panel">
        <h2>Ajukan Izin</h2>
        <?php if (!$izinTersedia): ?>
            <div class="msg warn">
                Fitur pengajuan izin belum aktif: tabel <b>pengajuan_izin</b> belum ada di database.
                Minta admin menjalankan <b>pengajuan_izin.sql</b>.
            </div>
        <?php elseif (!$pertemuanIzin): ?>
            <p class="empty">Belum ada pertemuan mendatang pada mata kuliah yang Anda ikuti.</p>
        <?php else: ?>
            <form method="post" action="dashboard.php?menu=izin" class="fx-form">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="aksi" value="izin_ajukan">

                <div>
                    <label for="f-pert">Pertemuan</label>
                    <select id="f-pert" name="id_pertemuan" required>
                        <option value="">- Pilih pertemuan -</option>
                        <?php foreach ($pertemuanIzin as $p): ?>
                            <option value="<?= e($p['id_pertemuan']) ?>">
                                <?= tglIndo($p['tanggal_pertemuan']) ?> &middot; <?= e(substr((string)$p['jam_mulai'], 0, 5)) ?> &middot; <?= e($p['nama_matkul']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="f-jenis">Jenis</label>
                    <select id="f-jenis" name="jenis" required>
                        <option value="izin">Izin</option>
                        <option value="sakit">Sakit</option>
                    </select>
                </div>

                <div>
                    <label for="f-ket">Keterangan</label>
                    <textarea id="f-ket" name="keterangan" rows="3" maxlength="300" required
                              placeholder="Contoh: mengikuti lomba kampus / surat dokter terlampir"></textarea>
                </div>

                <button type="submit" class="fx-btn">Kirim pengajuan</button>
            </form>
        <?php endif; ?>
    </section>

    <?php if ($izinTersedia): ?>
    <section class="panel">
        <h2>Riwayat Pengajuan</h2>
        <?php if (!$riwayatIzin): ?>
            <p class="empty">Belum ada pengajuan izin.</p>
        <?php else: ?>
            <div class="wrap-x">
            <table class="tbl">
                <tr><th>Diajukan</th><th>Mata Kuliah</th><th>Pertemuan</th><th>Jenis</th><th>Keterangan</th><th>Status</th></tr>
                <?php foreach ($riwayatIzin as $z): ?>
                <tr>
                    <td><?= e(fmtWaktu($z['tgl_ajuan'])) ?></td>
                    <td><?= e($z['nama_matkul'] ?? '-') ?></td>
                    <td><?= tglIndo($z['tanggal_pertemuan']) ?></td>
                    <td><?= e(ucfirst((string)$z['jenis'])) ?></td>
                    <td><?= e($z['keterangan'] ?? '-') ?></td>
                    <td><?= badgeMhs($z['status']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

<?php elseif ($menuAktif === 'profil'): ?>

    <section class="panel">
        <h2>Profil</h2>
        <?php if ($profil): ?>
            <dl class="info">
                <dt>Nama</dt><dd><?= e($namaUser) ?></dd>
                <dt>NIM</dt><dd><?= e($profil['nim_mahasiswa']) ?></dd>
                <dt>Fakultas</dt><dd><?= e($profil['nama_fakultas'] ?? '-') ?></dd>
                <dt>Program Studi</dt><dd><?= e($profil['nama_prodi'] ?? '-') ?></dd>
                <dt>Status Wajah</dt><dd><?= badgeWajah(!empty($profil['sudah_wajah'])) ?></dd>
            </dl>
        <?php else: ?>
            <p class="empty">Data profil tidak ditemukan.</p>
        <?php endif; ?>
    </section>

<?php else: ?>

    <?php if ($wajahBelum): ?>
        <div class="msg warn">
            Wajah Anda belum terdaftar. <a href="dashboard.php?menu=wajah">Daftarkan wajah sekarang</a> agar bisa presensi.
        </div>
    <?php endif; ?>

    <section class="panel">
        <h2>Informasi Presensi</h2>
        <p style="margin:0;">
            Presensi dilakukan lewat pemindai wajah di kelas, tanpa perlu masuk akun.
            Hasilnya dapat dilihat di menu <a href="dashboard.php?menu=hasil">Melihat Hasil Absensi</a>.
        </p>
    </section>

    <section class="panel">
        <h2>Mata Kuliah yang Diikuti</h2>
        <?php if (!$kelasDiikuti): ?>
            <p class="empty">Anda belum terdaftar pada mata kuliah mana pun. Hubungi akademik.</p>
        <?php else: ?>
            <div class="wrap-x">
            <table class="tbl">
                <tr><th>Mata Kuliah</th><th>Dosen</th></tr>
                <?php foreach ($kelasDiikuti as $kls): ?>
                <tr><td><?= e($kls['nama_matkul']) ?></td><td><?= e($kls['nama_dosen'] ?? '-') ?></td></tr>
                <?php endforeach; ?>
            </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
</main>
</div>

</div>
<?php if ($tampilKamera): ?>
<script>
window.DX_DAFTAR = <?= json_encode($configDaftar, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="<?= e($asset['face_api']) ?>"></script>
<script src="<?= e($asset['face_scan']) ?>"></script>
<script src="<?= e($asset['js_daftar']) ?>"></script>
<?php endif; ?>
</body>
</html>
