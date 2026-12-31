<?php
require_once __DIR__ . '/../../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = $_SESSION['user'] ?? null;
if (!is_array($user) || strtolower((string)($user['role'] ?? '')) !== 'dosen' || empty($user['id'])) {
    header('Location: ../../controller/login.php');
    exit;
}

$cekAktif = $pdo->prepare("SELECT status FROM dosen WHERE id_dosen = ?");
$cekAktif->execute([$user['id']]);
if (!$cekAktif->fetchColumn()) {
    $_SESSION = [];
    session_destroy();
    header('Location: ../../controller/login.php?dibekukan=1');
    exit;
}

if (!function_exists('e')) {
    function e($v): string
    {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('fmtWaktu')) {
    function fmtWaktu($v): string
    {
        if (!$v) {
            return '-';
        }
        $t = strtotime((string)$v);
        return $t ? date('d-m-Y H:i', $t) : '-';
    }
}
if (!function_exists('badgeStatus')) {
    function badgeStatus($s): string
    {
        $s = (string)$s;
        return '<span class="badge ' . e(strtolower($s)) . '">' . e(ucfirst($s)) . '</span>';
    }
}

function tglIndo($v): string
{
    $t = $v ? strtotime((string)$v) : false;
    return $t ? e(date('d-m-Y', $t)) : '-';
}

function dosenFlash(string $pesan, string $tipe = 'ok', string $menu = ''): void
{
    $_SESSION['flash_dosen'] = ['pesan' => $pesan, 'tipe' => $tipe];
    header('Location: dashboard_dosen.php' . ($menu !== '' ? '?menu=' . urlencode($menu) : ''));
    exit;
}

require_once __DIR__ . '/../../model/dosen/Model.php';
require_once __DIR__ . '/../../model/dosen/BuatAbsensi.php';
require_once __DIR__ . '/../../model/dosen/TutupAbsensi.php';
require_once __DIR__ . '/../../model/dosen/RekapAbsensi.php';
require_once __DIR__ . '/../../model/dosen/PengajuanIzin.php';
require_once __DIR__ . '/../../controller/dosen/BuatAbsensiController.php';
require_once __DIR__ . '/../../controller/dosen/TutupAbsensiController.php';
require_once __DIR__ . '/../../controller/dosen/RekapAbsensiController.php';
require_once __DIR__ . '/../../controller/dosen/IzinController.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$menuAktif = $_GET['menu'] ?? '';
if (!is_string($menuAktif) || !in_array($menuAktif, ['', 'buat', 'tutup', 'rekap', 'izin'], true)) {
    $menuAktif = '';
}

$ctlBuat  = new BuatAbsensiController($pdo, $user);
$ctlTutup = new TutupAbsensiController($pdo, $user);
$ctlRekap = new RekapAbsensiController($pdo, $user);
$ctlIzin  = new IzinController($pdo, $user);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals((string)$_SESSION['csrf'], $token)) {
        dosenFlash('Sesi tidak valid. Muat ulang halaman lalu coba lagi.', 'err', $menuAktif);
    }

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'buka') {
        $hasil = $ctlBuat->buka($_POST);
        dosenFlash($hasil['pesan'], $hasil['ok'] ? 'ok' : 'err', 'buat');
    }
    if ($aksi === 'tutup') {
        $idPertemuan = is_string($_POST['id_pertemuan'] ?? null) ? $_POST['id_pertemuan'] : '';
        $hasil = $ctlTutup->tutup($idPertemuan);
        dosenFlash($hasil['pesan'], $hasil['ok'] ? 'ok' : 'err', 'tutup');
    }
    if ($aksi === 'izin_setuju' || $aksi === 'izin_tolak') {
        $idIzin = is_string($_POST['id_izin'] ?? null) ? $_POST['id_izin'] : '';
        $hasil = $ctlIzin->ubahStatus($idIzin, $aksi === 'izin_setuju' ? 'disetujui' : 'ditolak');
        dosenFlash($hasil['pesan'], $hasil['ok'] ? 'ok' : 'err', 'izin');
    }

    dosenFlash('Aksi tidak dikenal.', 'err', $menuAktif);
}

$flash = $_SESSION['flash_dosen'] ?? null;
unset($_SESSION['flash_dosen']);

['sesiBuka' => $sesiBuka] = $ctlTutup->index();
['izinTersedia' => $izinTersedia, 'daftarIzin' => $daftarIzin, 'jumlahIzin' => $jumlahIzin] = $ctlIzin->index();

$matkulDiampu = [];
$ruanganList = [];
$daftarAbsensi = [];
$defTanggal = '';
$defMulai = '';
$defSelesai = '';
if ($menuAktif === 'buat') {
    [
        'matkulDiampu'  => $matkulDiampu,
        'ruanganList'   => $ruanganList,
        'daftarAbsensi' => $daftarAbsensi,
        'defTanggal'    => $defTanggal,
        'defMulai'      => $defMulai,
        'defSelesai'    => $defSelesai,
    ] = $ctlBuat->index();
}

$rekapPertemuan = [];
$detailPertemuan = null;
$detailRekap = [];
if ($menuAktif === 'rekap') {
    $idLihat = $_GET['pertemuan'] ?? '';
    $idLihat = is_string($idLihat) ? $idLihat : '';
    [
        'rekapPertemuan'  => $rekapPertemuan,
        'detailPertemuan' => $detailPertemuan,
        'detailRekap'     => $detailRekap,
    ] = $ctlRekap->index($idLihat);
}

$dbError = Model::$gagal ? 'Sebagian data tidak dapat dimuat saat ini. Silakan coba lagi.' : '';
$namaUser = (string)($user['nama'] ?? '');
$inisial = $namaUser !== '' ? mb_strtoupper(mb_substr($namaUser, 0, 1, 'UTF-8'), 'UTF-8') : '?';

$ikon = [
    'home'   => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
    'cek'    => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/>',
    'tambah' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
    'kunci'  => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
    'berkas' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
    'surat'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
];

$menu = [
    ['dashboard_dosen.php',            'home',   'Dashboard',       '',     0,                ''],
    [null,                             'cek',    'Absensi',         'grup', 0,                null],
    ['dashboard_dosen.php?menu=buat',  'tambah', 'Membuat Absensi', 'sub',  0,                'buat'],
    ['dashboard_dosen.php?menu=tutup', 'kunci',  'Tutup Absensi',   'sub',  count($sesiBuka), 'tutup'],
    [null,                             null,     '',                'sep',  0,                null],
    ['dashboard_dosen.php?menu=rekap', 'berkas', 'Rekap Absensi',   '',     0,                'rekap'],
    ['dashboard_dosen.php?menu=izin',  'surat',  'Pengajuan Izin',  '',     $jumlahIzin,      'izin'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><title>Dashboard Dosen</title>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<link rel="stylesheet" href="../../../public/dosen_ui.css?v=<?= (int)@filemtime(__DIR__ . '/../../../public/dosen_ui.css') ?>">
</head>
<body class="dash dx">
<script src="../../../public/dosen.js?v=<?= (int)@filemtime(__DIR__ . '/../../../public/dosen.js') ?>"></script>

<div class="dx-app">

<aside class="dx-side">
    <div class="dx-head">
        <div class="dx-logo" data-tip="Absensi Wajah" tabindex="0">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/>
                <path d="M9 10h.01M15 10h.01M9 14.5c.8.8 1.8 1.2 3 1.2s2.2-.4 3-1.2"/>
            </svg>
        </div>
        <div class="dx-brand">Absensi Wajah<small>Dashboard Dosen</small></div>
        <button type="button" class="dx-toggle" id="dxToggle" aria-label="Perkecil atau perbesar menu">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16"/>
            </svg>
        </button>
    </div>

    <nav class="dx-nav">
        <?php foreach ($menu as [$href, $k, $label, $jenis, $jml, $kunci]): ?>
            <?php if ($jenis === 'sep'): ?>
                <div class="dx-sep" role="separator"></div>
            <?php elseif ($jenis === 'grup'): ?>
                <div class="dx-item dx-group" data-tip="<?= e($label) ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><?= $ikon[$k] ?></svg>
                    <span class="dx-label"><?= e($label) ?></span>
                </div>
            <?php else:
                $aktif = ($kunci === $menuAktif);
            ?>
                <a href="<?= e($href) ?>" data-tip="<?= e($label) ?>" aria-label="<?= e($label) ?>"
                   class="dx-item <?= $jenis === 'sub' ? 'dx-sub' : '' ?> <?= $aktif ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><?= $ikon[$k] ?></svg>
                    <span class="dx-label"><?= e($label) ?></span>
                    <?php if ($jml > 0): ?>
                        <span class="dx-badge" aria-label="<?= (int)$jml ?> menunggu"><?= (int)$jml ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
</aside>

<div class="dx-content">

<header class="dx-top">
    <details class="dx-akun" id="dxAkun">
        <summary aria-label="Menu akun">
            <span class="dx-avatar"><?= e($inisial) ?></span>
        </summary>
        <div class="dx-drop">
            <div class="dx-drop-head">
                <span class="dx-avatar"><?= e($inisial) ?></span>
                <div>
                    <b><?= e($namaUser) ?></b>
                    <small>Dosen</small>
                </div>
            </div>
            <div class="dx-drop-bagian">
                <a href="../../controller/logout.php" class="dx-drop-item">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H6a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3h3M16 17l5-5-5-5M21 12H9"/></svg>
                    Keluar
                </a>
            </div>
            <div class="dx-drop-bagian">
                <div class="dx-tema" role="group" aria-label="Tema">
                    <button type="button" data-tema="perangkat" title="Ikuti perangkat" aria-label="Ikuti perangkat">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
                    </button>
                    <button type="button" data-tema="terang" title="Terang" aria-label="Terang">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                    </button>
                    <button type="button" data-tema="gelap" title="Gelap" aria-label="Gelap">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </details>
</header>

<main class="dx-main">
    <h1>Selamat datang, <?= e($namaUser) ?></h1>
    <p class="sub">Anda masuk sebagai <b>Dosen</b>.</p>
    <?php if ($dbError): ?><div class="msg err"><?= e($dbError) ?></div><?php endif; ?>
    <?php if ($flash): ?><div class="msg <?= e($flash['tipe']) ?>"><?= e($flash['pesan']) ?></div><?php endif; ?>

<?php if ($menuAktif === 'buat'): ?>
    <section class="panel">
        <h2>Membuat Absensi</h2>
        <?php if (!$matkulDiampu): ?>
            <p class="empty">Anda belum terdaftar sebagai pengampu mata kuliah mana pun. Hubungi akademik.</p>
        <?php elseif (!$ruanganList): ?>
            <p class="empty">Belum ada ruangan yang aktif. Hubungi akademik.</p>
        <?php else: ?>
            <form method="post" action="dashboard_dosen.php?menu=buat" class="fx-form">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="aksi" value="buka">

                <div>
                    <label for="fx-matkul">Mata Kuliah</label>
                    <select id="fx-matkul" name="id_pengampu" required>
                        <?php foreach ($matkulDiampu as $m): ?>
                            <option value="<?= e($m['id_pengampu']) ?>"><?= e($m['nama_matkul']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="fx-ruang">Ruangan</label>
                    <select id="fx-ruang" name="kode_ruangan" required>
                        <?php foreach ($ruanganList as $r): ?>
                            <option value="<?= e($r['kode_ruangan']) ?>"><?= e($r['kode_ruangan']) ?> - <?= e($r['jenis_ruangan']) ?> (kapasitas <?= e($r['kapasitas']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="fx-tgl">Tanggal Pertemuan</label>
                    <input id="fx-tgl" type="date" name="tanggal" value="<?= e($defTanggal) ?>" min="<?= e($defTanggal) ?>" required>
                </div>

                <div class="fx-baris">
                    <div>
                        <label for="fx-mulai">Jam Mulai</label>
                        <input id="fx-mulai" type="time" name="jam_mulai" value="<?= e($defMulai) ?>" required>
                    </div>
                    <div>
                        <label for="fx-selesai">Jam Selesai</label>
                        <input id="fx-selesai" type="time" name="jam_selesai" value="<?= e($defSelesai) ?>" required>
                    </div>
                </div>

                <button type="submit" class="fx-btn">Buat Absensi</button>
            </form>
            <p class="fx-catatan">Mahasiswa dapat presensi lewat halaman kamera mulai 15 menit sebelum jam mulai sampai jam selesai, selama absensi belum ditutup.</p>
        <?php endif; ?>

        <hr>
        <h3 style="margin-bottom:8px;">Daftar Absensi Saya</h3>
        <?php if (!$daftarAbsensi): ?>
            <p class="empty">Belum ada absensi yang dibuat.</p>
        <?php else: ?>
            <div class="wrap-x">
            <table class="tbl">
                <tr><th>Tanggal</th><th>Jam</th><th>Mata Kuliah</th><th>Ruangan</th><th>Status</th><th>Hadir</th><th></th></tr>
                <?php foreach ($daftarAbsensi as $a): ?>
                <tr>
                    <td><?= tglIndo($a['tanggal_pertemuan']) ?></td>
                    <td><?= e(substr((string)$a['jam_mulai'], 0, 5)) ?> - <?= e(substr((string)$a['jam_selesai'], 0, 5)) ?></td>
                    <td><?= e($a['nama_matkul']) ?></td>
                    <td><?= e($a['kode_ruangan']) ?></td>
                    <td><?= $a['status'] ? 'Terbuka' : 'Ditutup' ?></td>
                    <td><?= (int)$a['jml_hadir'] ?></td>
                    <td><a href="dashboard_dosen.php?menu=rekap&amp;pertemuan=<?= urlencode((string)$a['id_pertemuan']) ?>">Rekap</a></td>
                </tr>
                <?php endforeach; ?>
            </table>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($menuAktif === 'tutup'): ?>
    <section class="panel">
        <h2>Tutup Absensi</h2>
        <?php if (!$sesiBuka): ?>
            <p class="empty">Tidak ada sesi absensi yang sedang dibuka.</p>
        <?php else: ?>
            <div class="wrap-x">
            <table class="tbl">
                <tr><th>Tanggal</th><th>Jam</th><th>Mata Kuliah</th><th>Ruangan</th><th>Hadir</th><th></th></tr>
                <?php foreach ($sesiBuka as $s): ?>
                <tr>
                    <td><?= tglIndo($s['tanggal_pertemuan']) ?></td>
                    <td><?= e(substr((string)$s['jam_mulai'], 0, 5)) ?> - <?= e(substr((string)$s['jam_selesai'], 0, 5)) ?></td>
                    <td><?= e($s['nama_matkul']) ?></td>
                    <td><?= e($s['kode_ruangan']) ?></td>
                    <td><?= (int)$s['jml_hadir'] ?></td>
                    <td>
                        <form method="post" action="dashboard_dosen.php?menu=tutup" onsubmit="return confirm('Tutup absensi ini sekarang?');">
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                            <input type="hidden" name="aksi" value="tutup">
                            <input type="hidden" name="id_pertemuan" value="<?= e($s['id_pertemuan']) ?>">
                            <button type="submit">Tutup absensi</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($menuAktif === 'rekap'): ?>
    <section class="panel">
        <h2>Rekap Absensi</h2>
        <?php if (!$rekapPertemuan): ?>
            <p class="empty">Belum ada data pertemuan.</p>
        <?php else: ?>
            <div class="wrap-x">
            <table class="tbl">
                <tr><th>Tanggal</th><th>Mata Kuliah</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpha</th><th></th></tr>
                <?php foreach ($rekapPertemuan as $r): ?>
                <tr>
                    <td><?= tglIndo($r['tanggal_pertemuan']) ?></td>
                    <td><?= e($r['nama_matkul']) ?></td>
                    <td><?= (int)$r['hadir'] ?></td>
                    <td><?= (int)$r['izin'] ?></td>
                    <td><?= (int)$r['sakit'] ?></td>
                    <td><?= (int)$r['alpha'] ?></td>
                    <td><a href="dashboard_dosen.php?menu=rekap&amp;pertemuan=<?= urlencode((string)$r['id_pertemuan']) ?>">Detail</a></td>
                </tr>
                <?php endforeach; ?>
            </table>
            </div>
        <?php endif; ?>

        <?php if ($detailPertemuan): ?>
            <hr>
            <h3 style="margin-bottom:8px;">Rekap Kehadiran: <?= e($detailPertemuan['nama_matkul']) ?> (<?= tglIndo($detailPertemuan['tanggal_pertemuan']) ?>)</h3>
            <?php if (!$detailRekap): ?>
                <p class="empty">Belum ada data kehadiran pada pertemuan ini.</p>
            <?php else: ?>
                <div class="wrap-x">
                <table class="tbl">
                    <tr><th>NIM</th><th>Nama</th><th>Waktu Hadir</th><th>Status</th></tr>
                    <?php foreach ($detailRekap as $r): ?>
                    <tr>
                        <td><?= e($r['nim_mahasiswa']) ?></td>
                        <td><?= e($r['nama_mahasiswa']) ?></td>
                        <td><?= e(fmtWaktu($r['waktu_hadir'])) ?></td>
                        <td><?= badgeStatus($r['status_kehadiran']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

<?php elseif ($menuAktif === 'izin'): ?>
    <section class="panel">
        <h2>Pengajuan Izin</h2>
        <?php if (!$izinTersedia): ?>
            <div class="msg warn" style="text-align:left;">
                Tabel <b>pengajuan_izin</b> belum ada di database. Jalankan file <b>pengajuan_izin.sql</b> terlebih dahulu.
            </div>
        <?php elseif (!$daftarIzin): ?>
            <p class="empty">Belum ada pengajuan izin dari mahasiswa.</p>
        <?php else: ?>
            <div class="wrap-x">
            <table class="tbl">
                <tr><th>Mahasiswa</th><th>Mata Kuliah</th><th>Pertemuan</th><th>Jenis</th><th>Keterangan</th><th>Status</th><th></th></tr>
                <?php foreach ($daftarIzin as $z): ?>
                <tr>
                    <td><?= e($z['nama_mahasiswa']) ?><br><small><?= e($z['nim_mahasiswa']) ?></small></td>
                    <td><?= e($z['nama_matkul']) ?></td>
                    <td><?= tglIndo($z['tanggal_pertemuan']) ?></td>
                    <td><?= e($z['jenis']) ?></td>
                    <td><?= e($z['keterangan'] ?? '-') ?></td>
                    <td><?= badgeStatus($z['status']) ?></td>
                    <td>
                        <?php if ($z['status'] === 'menunggu'): ?>
                        <form method="post" action="dashboard_dosen.php?menu=izin" style="display:flex; gap:6px;">
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                            <input type="hidden" name="id_izin" value="<?= e($z['id_izin']) ?>">
                            <button type="submit" name="aksi" value="izin_setuju">Setujui</button>
                            <button type="submit" name="aksi" value="izin_tolak">Tolak</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
            </div>
        <?php endif; ?>
    </section>

<?php else: ?>
    <section class="panel">
        <h2>Ringkasan</h2>
        <p>Absensi yang sedang dibuka: <b><?= count($sesiBuka) ?></b>
            &middot; <a href="dashboard_dosen.php?menu=tutup">Tutup absensi</a></p>
        <p>Pengajuan izin menunggu: <b><?= (int)$jumlahIzin ?></b>
            &middot; <a href="dashboard_dosen.php?menu=izin">Lihat pengajuan</a></p>
        <p><a href="dashboard_dosen.php?menu=buat">Buat absensi baru</a></p>
    </section>
<?php endif; ?>
</main>

</div>
</div>

</body>
</html>
