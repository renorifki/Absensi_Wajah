<?php
require_once __DIR__ . '/../../../config/config.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$user = $_SESSION['user'] ?? [];
if (strtolower((string)($user['role'] ?? '')) !== 'akademik') {
    header('Location: ../../controller/login.php');
    exit;
}
$nama = (string)($user['nama'] ?? 'Akademik');

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

function selesai(string $hal, string $teks, string $tipe = 'ok'): void
{
    $_SESSION['flash_akademik'] = ['tipe' => $tipe, 'teks' => $teks];
    header('Location: dashboard_akademik.php?hal=' . urlencode($hal));
    exit;
}

function tabelRekap(array $baris): void
{
    if (!$baris) {
        echo '<p class="kosong">Belum ada data pertemuan.</p>';
        return;
    }
    ?>
    <div class="geser"><table>
        <tr><th>Tanggal</th><th>Mata Kuliah</th><th>Dosen</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpha</th><th></th></tr>
        <?php foreach ($baris as $r): ?>
        <tr>
            <td><?= $r['tanggal_pertemuan'] ? e(date('d-m-Y', strtotime($r['tanggal_pertemuan']))) : '-' ?></td>
            <td><?= e($r['nama_matkul']) ?></td>
            <td><?= e($r['nama_dosen'] ?? '-') ?></td>
            <td><?= (int)$r['hadir'] ?></td>
            <td><?= (int)$r['izin'] ?></td>
            <td><?= (int)$r['sakit'] ?></td>
            <td><?= (int)$r['alpha'] ?></td>
            <td><a href="?hal=laporan&amp;pertemuan=<?= urlencode((string)$r['id_pertemuan']) ?>">Detail</a></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php
}

require_once __DIR__ . '/../../model/akademik/Model.php';
require_once __DIR__ . '/../../model/akademik/Dashboard.php';
require_once __DIR__ . '/../../model/akademik/BuatAkun.php';
require_once __DIR__ . '/../../model/akademik/StatusAkun.php';
require_once __DIR__ . '/../../model/akademik/Laporan.php';
require_once __DIR__ . '/../../model/akademik/Jadwal.php';
require_once __DIR__ . '/../../controller/akademik/BaseController.php';
require_once __DIR__ . '/../../controller/akademik/DashboardController.php';
require_once __DIR__ . '/../../controller/akademik/BuatAkunController.php';
require_once __DIR__ . '/../../controller/akademik/StatusAkunController.php';
require_once __DIR__ . '/../../controller/akademik/LaporanController.php';
require_once __DIR__ . '/../../controller/akademik/JadwalController.php';

if (empty($_SESSION['csrf_akademik'])) {
    $_SESSION['csrf_akademik'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_akademik'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($csrf, BaseController::isi($_POST, 'csrf'))) {
    http_response_code(403);
    exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
}

$judulHalaman = [
    'dashboard' => 'Dashboard',
    'buat'      => 'Membuat Akun',
    'bekukan'   => 'Membekukan Akun',
    'aktifkan'  => 'Mengaktifkan Akun',
    'laporan'   => 'Laporan Absensi',
    'jadwal'    => 'Jadwal Kuliah',
];
$hal = BaseController::isi($_GET, 'hal');
if (!isset($judulHalaman[$hal])) {
    $hal = 'dashboard';
}
$adalahPost = $_SERVER['REQUEST_METHOD'] === 'POST';

$data = null;
$galatDb = null;
try {
    switch ($hal) {
        case 'dashboard':
            $data = (new DashboardController($pdo))->index();
            break;

        case 'buat':
            $ctl = new BuatAkunController($pdo);
            if ($adalahPost) {
                $hasil = $ctl->simpan($_POST);
                if ($hasil['ok']) {
                    selesai('buat', $hasil['pesan']);
                }
                $data = $hasil;
            } else {
                $data = $ctl->index();
            }
            break;

        case 'bekukan':
        case 'aktifkan':
            $ctl = new StatusAkunController($pdo, $hal);
            if ($adalahPost) {
                $hasil = $ctl->ubah(BaseController::isi($_POST, 'id_personal'));
                selesai($hal, $hasil['pesan'], $hasil['ok'] ? 'ok' : 'galat');
            }
            $data = $ctl->index(BaseController::isi($_GET, 'cari'));
            break;

        case 'laporan':
            $data = (new LaporanController($pdo))->index($_GET);
            break;

        case 'jadwal':
            $ctl = new JadwalController($pdo);
            if ($adalahPost) {
                if (BaseController::isi($_POST, 'aksi') === 'hapus') {
                    $hasil = $ctl->hapus((int)BaseController::isi($_POST, 'id_jadwal'));
                    selesai('jadwal', $hasil['pesan'], $hasil['ok'] ? 'ok' : 'galat');
                }
                $hasil = $ctl->simpan($_POST);
                if ($hasil['ok']) {
                    selesai('jadwal', $hasil['pesan']);
                }
                $data = $ctl->tampil($hasil['isian'], $hasil['galat']);
            } else {
                $data = $ctl->tampil($ctl->isianUbah((int)BaseController::isi($_GET, 'ubah')), []);
            }
            break;
    }
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $galatDb = 'Data tidak dapat dimuat saat ini. Silakan coba lagi.';
}

$flash = $_SESSION['flash_akademik'] ?? null;
unset($_SESSION['flash_akademik']);

$inisial = mb_strtoupper(mb_substr($nama, 0, 1, 'UTF-8'), 'UTF-8');

$ikon = [
    'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
    'orang'    => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/><path d="M17 4a4 4 0 010 8M18 15c3 .6 4 2.8 4 6"/>',
    'tambah'   => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
    'kunci'    => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/>',
    'buka'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 017.7-1.5"/>',
    'laporan'  => '<path d="M14 3H6v18h12V7z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
    'kalender' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    'panel'    => '<rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16"/>',
    'keluar'   => '<path d="M9 21H6a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3h3M16 17l5-5-5-5M21 12H9"/>',
    'komputer' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
    'matahari' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'bulan'    => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'wajah'    => '<path d="M4 8V6a2 2 0 012-2h2M16 4h2a2 2 0 012 2v2M20 16v2a2 2 0 01-2 2h-2M8 20H6a2 2 0 01-2-2v-2"/><path d="M9 10h.01M15 10h.01M9 14.5c1.6 1.5 4.4 1.5 6 0"/>',
];
$svg = fn(string $k) => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $ikon[$k] . '</svg>';
$link = function (string $tujuan, string $k, string $label, string $kelas = '') use ($hal, $svg) {
    $kelas = trim($kelas . ($hal === $tujuan ? ' aktif' : ''));
    return '<a href="dashboard_akademik.php?hal=' . $tujuan . '" class="' . $kelas . '" title="' . e($label) . '">'
         . $svg($k) . '<span>' . e($label) . '</span></a>';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judulHalaman[$hal]) ?> - Akademik</title>
<link rel="stylesheet" href="../../../public/akademik_ui.css?v=<?= (int)@filemtime(__DIR__ . '/../../../public/akademik_ui.css') ?>">
<script src="../../../public/akademik.js?v=<?= (int)@filemtime(__DIR__ . '/../../../public/akademik.js') ?>"></script>
</head>
<body>
<div class="shell">

<aside class="sidebar">
    <div class="brand">
        <div class="logo"><?= $svg('wajah') ?></div>
        <div class="brand-teks"><b>Absensi Wajah</b><small>Dashboard Akademik</small></div>
        <button type="button" class="tombol-menu" id="tombolMenu" aria-label="Perkecil atau perbesar menu"><?= $svg('panel') ?></button>
    </div>
    <nav>
        <?= $link('dashboard', 'home', 'Dashboard') ?>
        <div class="grup" title="Akun"><?= $svg('orang') ?><span>Akun</span></div>
        <?= $link('buat', 'tambah', 'Membuat Akun', 'anak') ?>
        <?= $link('bekukan', 'kunci', 'Membekukan Akun', 'anak') ?>
        <?= $link('aktifkan', 'buka', 'Mengaktifkan Akun', 'anak') ?>
        <hr>
        <?= $link('laporan', 'laporan', 'Laporan Absensi') ?>
        <?= $link('jadwal', 'kalender', 'Jadwal Kuliah') ?>
    </nav>
</aside>

<div class="utama">
<header class="topbar">
    <button type="button" class="avatar" id="tombolProfil" aria-haspopup="true" aria-expanded="false">
        <?= e($inisial) ?>
    </button>
    <div class="menu-profil" id="menuProfil" hidden>
        <div class="mp-kepala">
            <span class="avatar"><?= e($inisial) ?></span>
            <div><b><?= e($nama) ?></b><small>Akademik</small></div>
        </div>
        <div class="mp-bagian">
            <a class="mp-item" href="../../controller/logout.php"><?= $svg('keluar') ?>Keluar</a>
        </div>
        <div class="mp-bagian">
            <div class="pilih-tema" role="group" aria-label="Tema">
                <button type="button" data-tema="perangkat" title="Ikuti perangkat" aria-label="Ikuti perangkat"><?= $svg('komputer') ?></button>
                <button type="button" data-tema="terang" title="Terang" aria-label="Terang"><?= $svg('matahari') ?></button>
                <button type="button" data-tema="gelap" title="Gelap" aria-label="Gelap"><?= $svg('bulan') ?></button>
            </div>
        </div>
    </div>
</header>

<main class="isi">
    <?php if ($hal === 'dashboard'): ?>
        <h1>Selamat datang, <?= e($nama) ?></h1>
        <p class="sub">Anda masuk sebagai <b>Akademik</b>.</p>
    <?php else: ?>
        <h1><?= e($judulHalaman[$hal]) ?></h1>
    <?php endif; ?>

    <?php if ($flash): ?><div class="pesan <?= e($flash['tipe']) ?>"><?= e($flash['teks']) ?></div><?php endif; ?>
    <?php if ($galatDb): ?><div class="pesan galat"><?= e($galatDb) ?></div><?php endif; ?>
    <?php foreach ($data['galat'] ?? [] as $g): ?><div class="pesan galat"><?= e($g) ?></div><?php endforeach; ?>

<?php if ($data !== null): ?>

<?php if ($hal === 'dashboard'): ?>
    <section class="panel">
        <div class="kartu-angka">
            <?php foreach ($data['ringkasan'] as $label => $jumlah): ?>
                <div><b><?= (int)$jumlah ?></b><?= e($label) ?></div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="panel">
        <h2>Rekap Kehadiran Terbaru</h2>
        <?php tabelRekap($data['rekap']); ?>
        <p><a href="?hal=laporan">Lihat semua laporan absensi</a></p>
    </section>

<?php elseif ($hal === 'buat'): $f = $data['isian']; ?>
    <section class="panel">
        <form method="post" action="?hal=buat" class="form" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <label>Peran
                <select name="peran" id="pilihPeran">
                    <?php foreach (BuatAkunController::PERAN_BOLEH as $p): ?>
                        <option <?= $f['peran'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Nama lengkap <input name="nama" value="<?= e($f['nama']) ?>" required maxlength="100"></label>
            <label data-untuk="Mahasiswa">NIM <input name="nim" value="<?= e($f['nim']) ?>" maxlength="10" inputmode="numeric"></label>
            <label data-untuk="Mahasiswa">Fakultas
                <select name="fakultas">
                    <option value="">Pilih...</option>
                    <?php foreach ($data['fakultas'] as $fk): ?>
                        <option value="<?= e($fk['id_fakultas']) ?>" <?= (string)$fk['id_fakultas'] === $f['fakultas'] ? 'selected' : '' ?>><?= e($fk['nama_fakultas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Email <input type="email" name="email" id="email" value="<?= e($f['email']) ?>" required maxlength="100"></label>
            <label>Password awal <input type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
            <button class="utama-btn">Buat akun</button>
        </form>
    </section>

<?php elseif ($hal === 'bekukan' || $hal === 'aktifkan'): $beku = $hal === 'bekukan'; ?>
    <section class="panel">
        <form method="get" class="filter">
            <input type="hidden" name="hal" value="<?= e($hal) ?>">
            <input type="search" name="cari" value="<?= e($data['cari']) ?>" placeholder="Cari nama, email, atau NIM">
            <button>Cari</button>
        </form>
        <?php if (!$data['akun']): ?>
            <p class="kosong"><?= $beku ? 'Tidak ada akun aktif yang cocok.' : 'Tidak ada akun beku yang cocok.' ?></p>
        <?php else: ?>
        <div class="geser"><table>
            <tr><th>Nama</th><th>Peran</th><th>NIM</th><th>Email</th><th></th></tr>
            <?php foreach ($data['akun'] as $a): ?>
            <tr>
                <td><?= e($a['nama']) ?></td>
                <td><?= e($a['peran']) ?></td>
                <td><?= e($a['nim'] ?? '-') ?></td>
                <td><?= e($a['email'] ?? '-') ?></td>
                <td>
                    <form method="post" action="?hal=<?= e($hal) ?>"
                          data-konfirmasi="<?= $beku ? 'Bekukan' : 'Aktifkan' ?> akun <?= e($a['nama']) ?>?">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="id_personal" value="<?= e($a['id_personal']) ?>">
                        <button class="<?= $beku ? 'bahaya' : 'utama-btn' ?>"><?= $beku ? 'Bekukan' : 'Aktifkan' ?></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table></div>
        <?php endif; ?>
    </section>

<?php elseif ($hal === 'laporan'): $f = $data['filter']; ?>
    <?php if ($data['pertemuan'] !== ''): ?>
    <section class="panel">
        <h2>Detail Kehadiran</h2>
        <?php if ($info = $data['info']): ?>
            <p class="sub"><?= e($info['nama_matkul']) ?>, <?= e($info['nama_dosen'] ?? '-') ?>,
                <?= $info['tanggal_pertemuan'] ? e(date('d-m-Y', strtotime($info['tanggal_pertemuan']))) : '-' ?></p>
        <?php endif; ?>
        <?php if (!$data['detail']): ?>
            <p class="kosong">Belum ada data kehadiran untuk pertemuan ini.</p>
        <?php else: ?>
        <div class="geser"><table>
            <tr><th>NIM</th><th>Nama</th><th>Status</th></tr>
            <?php foreach ($data['detail'] as $d): ?>
                <tr><td><?= e($d['nim']) ?></td><td><?= e($d['nama'] ?? '-') ?></td><td><?= e($d['status_kehadiran']) ?></td></tr>
            <?php endforeach; ?>
        </table></div>
        <?php endif; ?>
        <p><a href="?hal=laporan">Kembali ke semua laporan</a></p>
    </section>
    <?php else: ?>
    <section class="panel">
        <form method="get" class="filter">
            <input type="hidden" name="hal" value="laporan">
            <label>Dari <input type="date" name="dari" value="<?= e($f['dari']) ?>"></label>
            <label>Sampai <input type="date" name="sampai" value="<?= e($f['sampai']) ?>"></label>
            <label>Mata kuliah
                <select name="matkul">
                    <option value="">Semua</option>
                    <?php foreach ($data['matkul'] as $m): ?>
                        <option value="<?= e($m['id_matkul']) ?>" <?= (string)$m['id_matkul'] === $f['matkul'] ? 'selected' : '' ?>><?= e($m['nama_matkul']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button>Tampilkan</button>
        </form>
        <?php tabelRekap($data['rekap']); ?>
    </section>
    <?php endif; ?>

<?php elseif ($hal === 'jadwal'): $f = $data['isian']; ?>
    <section class="panel">
        <h2><?= $f['id_jadwal'] ? 'Ubah Jadwal' : 'Tambah Jadwal' ?></h2>
        <form method="post" action="?hal=jadwal" class="form">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_jadwal" value="<?= (int)$f['id_jadwal'] ?>">
            <label class="lebar">Mata kuliah dan dosen
                <select name="id_pengampu" required>
                    <option value="">Pilih...</option>
                    <?php foreach ($data['pengampu'] as $p): ?>
                        <option value="<?= e($p['id_pengampu']) ?>" <?= (string)$p['id_pengampu'] === (string)$f['id_pengampu'] ? 'selected' : '' ?>>
                            <?= e($p['nama_matkul']) ?> - <?= e($p['nama_dosen'] ?? 'belum ada dosen') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Hari
                <select name="hari">
                    <?php foreach ($data['hari'] as $h): ?><option <?= $f['hari'] === $h ? 'selected' : '' ?>><?= e($h) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Kelas <input name="kelas" value="<?= e($f['kelas']) ?>" required maxlength="20"></label>
            <label>Jam mulai <input type="time" name="jam_mulai" value="<?= e($f['jam_mulai']) ?>" required></label>
            <label>Jam selesai <input type="time" name="jam_selesai" value="<?= e($f['jam_selesai']) ?>" required></label>
            <label>Ruang <input name="ruang" value="<?= e($f['ruang']) ?>" required maxlength="30"></label>
            <div class="aksi">
                <button class="utama-btn">Simpan jadwal</button>
                <?php if ($f['id_jadwal']): ?><a href="?hal=jadwal">Batal</a><?php endif; ?>
            </div>
        </form>
    </section>
    <section class="panel">
        <h2>Daftar Jadwal</h2>
        <?php if (!$data['jadwal']): ?>
            <p class="kosong">Belum ada jadwal.</p>
        <?php else: ?>
        <div class="geser"><table>
            <tr><th>Hari</th><th>Jam</th><th>Mata Kuliah</th><th>Dosen</th><th>Kelas</th><th>Ruang</th><th></th></tr>
            <?php foreach ($data['jadwal'] as $j): ?>
            <tr>
                <td><?= e($j['hari']) ?></td>
                <td><?= e(substr((string)$j['jam_mulai'], 0, 5)) ?> - <?= e(substr((string)$j['jam_selesai'], 0, 5)) ?></td>
                <td><?= e($j['nama_matkul']) ?></td>
                <td><?= e($j['nama_dosen'] ?? '-') ?></td>
                <td><?= e($j['kelas']) ?></td>
                <td><?= e($j['ruang']) ?></td>
                <td><div class="aksi">
                    <a href="?hal=jadwal&amp;ubah=<?= (int)$j['id_jadwal'] ?>">Ubah</a>
                    <form method="post" action="?hal=jadwal" data-konfirmasi="Hapus jadwal ini?">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id_jadwal" value="<?= (int)$j['id_jadwal'] ?>">
                        <button class="bahaya">Hapus</button>
                    </form>
                </div></td>
            </tr>
            <?php endforeach; ?>
        </table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php endif; ?>
</main>
</div>
</div>
</body>
</html>
