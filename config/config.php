<?php
// Pengaturan lokal dibaca dari file .env di akar proyek (contoh: .env.example).
$env = [];
$berkasEnv = __DIR__ . '/../.env';
if (is_file($berkasEnv)) {
    foreach (file($berkasEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
        $baris = trim($baris);
        if ($baris === '' || $baris[0] === '#' || strpos($baris, '=') === false) {
            continue;
        }
        [$kunci, $nilai] = explode('=', $baris, 2);
        $env[trim($kunci)] = trim($nilai, " \t\"'");
    }
}

$debug = ($env['APP_DEBUG'] ?? 'false') === 'true';
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

try {
    $pdo = new PDO(
        sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            $env['DB_HOST'] ?? 'localhost',
            $env['DB_PORT'] ?? '5432',
            $env['DB_NAME'] ?? 'Absensi_Mahasiswa'
        ),
        $env['DB_USER'] ?? 'postgres',
        $env['DB_PASS'] ?? ''
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    date_default_timezone_set('Asia/Jakarta');
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
} catch (PDOException $e) {
    error_log($e->getMessage());
    die($debug
        ? 'Koneksi database gagal: ' . htmlspecialchars($e->getMessage())
        : 'Koneksi database gagal. Periksa file .env.');
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}
