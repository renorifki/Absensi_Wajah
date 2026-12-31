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
<title>Absensi Wajah - Presensi Biometrik</title>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<link rel="stylesheet" href="../../public/style.css">
<link rel="stylesheet" href="../../public/dashboard-glass.css">
</head>
<body>
<header>
    <div class="logo">Sistem Presensi Biometrik Kampus</div>
    <div class="nav-links">
        <a href="../view/index.php">Beranda</a>
        <?php if ($user): ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php" style="color: var(--bad);">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </div>
</header>

<main class="page">
    <h1>Absensi wajah</h1>
    <p class="sub">Pilih kelas yang absensinya sudah dibuka dosen, lalu hadapkan wajah ke kamera. Tidak perlu login.</p>

    <section class="panel">
        <h2>Pilih kelas</h2>
        <p style="margin-bottom: 0;">Hanya kelas yang sedang dibuka dosen yang muncul. Ketuk salah satu untuk langsung ke pemindaian wajah.</p>
        <div class="courses" id="daftarKelas"><p class="empty">Memuat kelas...</p></div>
    </section>
</main>

<script>
    const URL_CONTROLLER = 'AbsensiController.php';
    const boxKelas = document.getElementById('daftarKelas');

    function tampilPesan(teks) {
        boxKelas.innerHTML = '';
        const p = document.createElement('p');
        p.className = 'empty';
        p.textContent = teks;
        boxKelas.appendChild(p);
    }

    async function muatKelas() {
        let list = [];
        try {
            const res = await fetch(URL_CONTROLLER + '?aksi=daftar', { cache: 'no-store' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            list = (await res.json()).pertemuan || [];
        } catch (err) {
            tampilPesan('Daftar kelas tidak dapat dimuat. Periksa koneksi lalu muat ulang halaman.');
            return;
        }
        if (!list.length) {
            tampilPesan('Belum ada sesi absensi yang dibuka dosen. Coba lagi saat kelas dimulai.');
            return;
        }
        boxKelas.innerHTML = '';
        list.forEach((k) => {
            const a = document.createElement('a');
            a.className = 'course open';
            a.href = URL_CONTROLLER + '?aksi=scan&pertemuan=' + encodeURIComponent(k.id_pertemuan);
            const isi = document.createElement('div');
            const b = document.createElement('b');
            b.textContent = k.nama_matkul;
            const s = document.createElement('span');
            s.textContent = k.jam_mulai + '–' + k.jam_selesai + ' · Ruang ' + k.kode_ruangan;
            isi.append(b, s);
            const badge = document.createElement('span');
            badge.className = 'badge';
            badge.textContent = 'Sesi dibuka';
            a.append(isi, badge);
            boxKelas.appendChild(a);
        });
    }
    muatKelas();
    setInterval(muatKelas, 20000);
</script>
</body>
</html>
