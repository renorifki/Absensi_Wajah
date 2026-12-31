<?php
if (!defined('DASHBOARD_OK')) {
    header('Location: ../dashboard.php');
    exit;
}

require_once __DIR__ . '/../../model/mahasiswa/MahasiswaModel.php';
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/BerandaController.php';
require_once __DIR__ . '/WajahController.php';
require_once __DIR__ . '/HasilAbsensiController.php';
require_once __DIR__ . '/IzinController.php';

if (!function_exists('fmtWaktu')) {
    function fmtWaktu($v): string
    {
        $t = $v ? strtotime((string)$v) : false;
        return $t ? date('d-m-Y H:i', $t) : '-';
    }
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$model = new MahasiswaModel($pdo, $user['id']);
$menu = is_string($_GET['menu'] ?? null) ? $_GET['menu'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new IzinController($user, $model))->tanganiPost($menu);
}

switch ($menu) {
    case 'wajah':
        (new WajahController($user, $model))->index();
        break;

    case 'hasil':
        (new HasilAbsensiController($user, $model))->index();
        break;

    case 'izin':
        (new IzinController($user, $model))->index();
        break;

    case 'profil':
        (new BerandaController($user, $model))->profil();
        break;

    default:
        (new BerandaController($user, $model))->beranda();
}
