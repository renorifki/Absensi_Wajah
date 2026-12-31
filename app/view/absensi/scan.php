<?php
if (!defined('ABSENSI_VIEW')) {
    header('Location: ../../controller/AbsensiController.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Presensi Wajah</title>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<link rel="stylesheet" href="../../public/style.css">
<link rel="stylesheet" href="../../public/dashboard-glass.css">
</head>
<body>
<header>
    <div class="logo">Presensi Wajah Mahasiswa</div>
    <div class="nav-links">
        <a href="AbsensiController.php">Ganti kelas</a>
        <a href="../view/index.php">Beranda</a>
    </div>
</header>

<main class="page">
    <h1>Absensi wajah mahasiswa</h1>
    <p class="sub">Ikuti petunjuk di layar: gerakkan kepala perlahan untuk memverifikasi kehadiran.</p>

<?php if (!$kelas): ?>
    <section class="panel">
        <?php if ($dbError): ?>
            <div class="msg err"><?= e($dbError) ?></div>
        <?php else: ?>
            <div class="msg warn">Sesi absensi ini tidak sedang dibuka (sudah ditutup, belum dimulai, atau bukan hari ini).</div>
        <?php endif; ?>
        <div class="row center"><a class="button" href="AbsensiController.php">Pilih kelas lain</a></div>
    </section>
<?php else: ?>
    <ol class="steps" aria-label="Langkah absensi">
        <li class="done" id="s1">Pilih mata kuliah</li>
        <li class="on" id="s2">Pindai wajah</li>
        <li id="s3">Selesai</li>
    </ol>

    <section class="panel" id="panelScan">
        <span class="chip"><?= e($kelas['nama_matkul']) ?></span>
        <p style="margin: 8px 0 0;">
            <?= e(substr($kelas['jam_mulai'], 0, 5)) ?>&ndash;<?= e(substr($kelas['jam_selesai'], 0, 5)) ?>
            &middot; Ruang <?= e($kelas['kode_ruangan']) ?>
            <?php if (!empty($kelas['nama_dosen'])): ?>&middot; <?= e($kelas['nama_dosen']) ?><?php endif; ?>
        </p>

        <?php require __DIR__ . '/_kamera.php'; ?>

        <div id="catatan" class="msg" hidden></div>
        <div class="row center"><a class="button ghost" href="AbsensiController.php">Ganti mata kuliah</a></div>
    </section>

    <section class="panel" id="panelHasil" hidden>
        <div class="result">
            <div class="tick" aria-hidden="true">✓</div>
            <h2 id="hasilJudul">Absensi tercatat</h2>
            <dl class="info" id="hasilDl"></dl>
        </div>
        <div class="row center">
            <a class="button" href="AbsensiController.php">Absen mata kuliah lain</a>
            <a class="button ghost" href="../view/index.php">Beranda</a>
        </div>
    </section>
<?php endif; ?>
</main>

<?php if ($kelas): ?>
<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.12/dist/face-api.js"></script>
<script src="../../public/face-scan.js"></script>
<script>
(() => {
    if (typeof FaceScan === 'undefined') {
        document.getElementById('instruksi').textContent = 'File face-scan.js tidak ditemukan. Pastikan file ada di folder public/ (public/face-scan.js) lalu muat ulang (Ctrl+F5).';
        document.getElementById('instruksi').dataset.nada = 'err';
        return;
    }
    const URL_CONTROLLER = 'AbsensiController.php';
    const ID_PERTEMUAN = <?= json_encode($kelas['id_pertemuan']) ?>;
    const catatan = document.getElementById('catatan');

    function tampilCatatan(teks, tipe) {
        catatan.hidden = !teks;
        catatan.className = 'msg ' + (tipe || '');
        catatan.textContent = teks || '';
    }

    function tampilSelesai(data) {
        const sudah = data.status === 'sudah_hadir';
        document.getElementById('hasilJudul').textContent = sudah ? 'Anda sudah tercatat di mata kuliah ini' : 'Absensi tercatat';
        const baris = [['Nama', data.nama], ['NIM', data.nim], ['Mata kuliah', data.matkul], ['Waktu', data.waktu + ' WIB']];
        if (sudah && data.keterangan) baris.push(['Keterangan', data.keterangan]);
        const dl = document.getElementById('hasilDl');
        dl.innerHTML = '';
        baris.forEach(([k, v]) => {
            const dt = document.createElement('dt'); dt.textContent = k;
            const dd = document.createElement('dd'); dd.textContent = v;
            dl.append(dt, dd);
        });
        document.getElementById('panelScan').hidden = true;
        document.getElementById('panelHasil').hidden = false;
        document.getElementById('s2').className = 'done';
        document.getElementById('s3').className = 'done';
    }

    const scanner = FaceScan({
        async onSelesai(descs) {
            tampilCatatan('');
            const res = await fetch(URL_CONTROLLER + '?aksi=proses', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id_pertemuan: ID_PERTEMUAN, descriptor: descs[0] })
            });
            const data = await res.json();

            if (data.status === 'hadir' || data.status === 'sudah_hadir') {
                scanner.hentikan();
                tampilSelesai(data);
                return { teks: '', nada: 'ok', jeda: 0 };
            }
            if (data.status === 'bukan_peserta') {
                tampilCatatan(data.nama + ' (NIM ' + data.nim + ') tidak terdaftar sebagai peserta ' + data.matkul + '.', 'err');
                return { teks: data.nama + ' - bukan peserta kuliah ini', nada: 'peringatan', jeda: 4000 };
            }
            if (data.status === 'tidak_dikenali') {
                tampilCatatan(data.pesan, 'err');
                return { teks: 'Wajah tidak dikenali', nada: 'err', jeda: 3000 };
            }
            tampilCatatan(data.pesan || 'Terjadi kesalahan.', 'err');
            return { teks: 'Presensi gagal', nada: 'err', jeda: 3000 };
        }
    });
})();
</script>
<?php endif; ?>
</body>
</html>
