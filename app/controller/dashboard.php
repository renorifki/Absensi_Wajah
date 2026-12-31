<?php
require __DIR__ . '/../../config/config.php';

$user = $_SESSION['user'] ?? null;
if (!is_array($user) || empty($user['id'])) {
    header('Location: logout.php');
    exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate');

$qs = $_SERVER['QUERY_STRING'] ?? '';
$qs = $qs !== '' ? '?' . $qs : '';

switch ((string)($user['role'] ?? '')) {
    case 'akademik':
        header('Location: ../view/akademik/dashboard_akademik.php' . $qs);
        exit;

    case 'dosen':
        header('Location: ../view/dosen/dashboard_dosen.php' . $qs);
        exit;

    case 'mahasiswa':
        define('DASHBOARD_OK', true);
        require __DIR__ . '/mahasiswa/dashboard_mahasiswa.php';
        break;

    default:
        header('Location: logout.php');
        exit;
}
