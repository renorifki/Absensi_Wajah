<?php
require __DIR__ . '/../../config/config.php';

$user     = $_SESSION['user'] ?? null;
$peran    = $user['role'] ?? '';
$ada_logo = is_file(__DIR__ . '/../../public/logo.png');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Beranda - Presensi Biometrik Wajah</title>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        font-family: "Public Sans", "Segoe UI", Roboto, Arial, sans-serif;
        color: #14262d;
        background: #fff;
    }

    header {
        height: 69px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 55px 0 47px;
        background: #fff;
        border-top: 7px solid #1f3a40;
        border-bottom: 1px solid #d9e0e3;
    }

    .logo {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .logo-img {
        height: 32px;
        width: auto;
        display: block;
    }

    .logo span {
        font-size: 17px;
        font-weight: 700;
        color: #14262d;
    }

    .nav-links {
        display: flex;
        align-items: center;
        gap: 24px;
    }

    .nav-links a {
        font-size: 13px;
        font-weight: 600;
        letter-spacing: .12em;
        text-transform: uppercase;
        text-decoration: none;
        color: #4b5d66;
    }

    .nav-links a:hover {
        color: #14808b;
    }

    .nav-links a.logout {
        color: #c0392b;
    }

    .hero {
        flex: 1;
        min-height: 480px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
        text-align: center;
        background-image:
            linear-gradient(rgba(8, 22, 27, .66), rgba(8, 22, 27, .72)),
            url('../../public/itsm.jpg');
        background-size: cover;
        background-position: center;
    }

    .hero-isi {
        max-width: 700px;
        color: #fff;
    }

    .hero-isi h1 {
        font-size: 38px;
        font-weight: 800;
        line-height: 1.64;
        letter-spacing: .2em;
        text-transform: uppercase;
    }

    .garis {
        width: 560px;
        max-width: 100%;
        height: 1px;
        margin: 26px auto 20px;
        background: rgba(255, 255, 255, .7);
    }

    .hero-isi p {
        font-size: 21px;
        letter-spacing: .01em;
    }

    .btn-utama {
        display: inline-block;
        margin-top: 29px;
        padding: 0 34px;
        height: 48px;
        line-height: 48px;
        border-radius: 3px;
        background: #14808b;
        color: #fff;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: .15em;
        text-transform: uppercase;
        text-decoration: none;
        transition: background .2s;
    }

    .btn-utama:hover {
        background: #0f6770;
    }

    @media (max-width: 700px) {
        header {
            padding: 0 16px;
        }

        .logo span {
            font-size: 14px;
        }

        .hero-isi h1 {
            font-size: 20px;
            letter-spacing: .14em;
        }

        .hero-isi p {
            font-size: 16px;
        }
    }
</style>
</head>
<body>
<header>
    <div class="logo">
        <?php if ($ada_logo): ?>
            <img src="../../public/logo.png" alt="Logo Kampus" class="logo-img">
        <?php endif; ?>
        <span>Sistem Presensi Biometrik Kampus</span>
    </div>
    <div class="nav-links">
        <?php if ($user): ?>
            <a href="../controller/dashboard.php">Dashboard <?= e(ucfirst($peran)) ?></a>
            <a href="../controller/logout.php" class="logout">Logout</a>
        <?php else: ?>
            <a href="../controller/login.php">Login</a>
        <?php endif; ?>
    </div>
</header>

<main class="hero">
    <div class="hero-isi">
        <h1>"Pembelajaran tidak datang secara kebetulan, melainkan harus diupayakan dengan semangat dan ketekunan."</h1>
        <div class="garis"></div>
        <p>Kampus Prestasi Berbasis Teknologi</p>
        <a href="../controller/AbsensiController.php" class="btn-utama">Absensi Wajah</a>
    </div>
</main>
</body>
</html>