<?php
require __DIR__ . '/../../config/config.php';
require __DIR__ . '/../model/login_model.php';

if (!function_exists('e')) {
    function e($teks): string
    {
        return htmlspecialchars((string)$teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

const BATAS_GAGAL = 5;
const JEDA_DETIK  = 300;

const TUJUAN = [
    'mahasiswa' => ['dashboard.php'],
    'dosen'     => ['../view/dosen/dashboard_dosen.php'],
    'akademik'  => ['../view/akademik/dashboard_akademik.php'],
];

function halamanTujuan(string $role): string
{
    $kandidat = TUJUAN[$role] ?? ['dashboard.php'];
    foreach ($kandidat as $path) {
        if (is_file(__DIR__ . '/' . $path)) {
            return $path;
        }
    }
    return $kandidat[0];
}

$model = new LoginModel($pdo);

$dibekukan = isset($_GET['dibekukan']);

if ($dibekukan) {
    $_SESSION = [];
} elseif (isset($_SESSION['user'])) {
    header('Location: ' . halamanTujuan((string)($_SESSION['user']['role'] ?? '')));
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$error = $dibekukan ? 'Akun Anda dibekukan atau tidak aktif. Hubungi akademik.' : '';

$roleDipilih = $_POST['role'] ?? $_GET['role'] ?? 'mahasiswa';
if (!LoginModel::roleValid($roleDipilih)) {
    $roleDipilih = 'mahasiswa';
}

$identifier = (isset($_POST['identifier']) && is_string($_POST['identifier'])) ? trim($_POST['identifier']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error      = '';
    $password   = (isset($_POST['password']) && is_string($_POST['password'])) ? $_POST['password'] : '';
    $tokenKirim = (isset($_POST['csrf']) && is_string($_POST['csrf'])) ? $_POST['csrf'] : '';

    $gagal = $_SESSION['gagal'] ?? ['n' => 0, 't' => 0];
    if (time() - (int)$gagal['t'] >= JEDA_DETIK) {
        $gagal = ['n' => 0, 't' => 0];
    }

    if ($gagal['n'] >= BATAS_GAGAL) {
        $menit = (int)ceil((JEDA_DETIK - (time() - (int)$gagal['t'])) / 60);
        $error = 'Terlalu banyak percobaan gagal. Coba lagi sekitar ' . max(1, $menit) . ' menit lagi.';
    } elseif (!hash_equals($_SESSION['csrf'], $tokenKirim)) {
        $error = 'Sesi formulir sudah kedaluwarsa. Silakan coba login lagi.';
    } else {
        $sandiSalah = false;

        try {
            $akun = false;
            if ($identifier !== '' && strlen($password) <= 1024) {
                $akun = $model->cariAkun($roleDipilih, $identifier);
            }

            if (LoginModel::sandiCocok($akun, $password)) {
                $orang = $model->ambilProfil($roleDipilih, $akun['id_personal']);

                if ($orang && !LoginModel::statusAktif($orang['status'])) {
                    $error = 'Akun Anda dibekukan. Hubungi akademik untuk mengaktifkan kembali.';
                } elseif ($orang) {
                    $model->rehashJikaPerlu($akun, $password);

                    session_regenerate_id(true);
                    unset($_SESSION['gagal']);
                    $_SESSION['csrf'] = bin2hex(random_bytes(32));
                    $_SESSION['user'] = ['id' => $orang['id'], 'nama' => $orang['nama'], 'role' => $roleDipilih];
                    header('Location: ' . halamanTujuan($roleDipilih));
                    exit;
                }
            } else {
                $sandiSalah = true;
            }
        } catch (PDOException $e) {
            error_log('login.php: ' . $e->getMessage());
            $error = 'Terjadi gangguan pada sistem. Coba lagi nanti atau hubungi akademik.';
        }

        if ($error === '') {
            $error = 'Gagal masuk. Periksa kembali NIM/email dan password Anda.';
        }

        if ($sandiSalah) {
            $gagal['n']++;
            $gagal['t'] = time();
            $_SESSION['gagal'] = $gagal;
        }
    }
}

require __DIR__ . '/../view/login_view.php';
