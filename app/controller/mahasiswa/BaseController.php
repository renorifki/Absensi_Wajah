<?php
abstract class BaseController
{
    protected const FILE_DAFTAR_WAJAH = __DIR__ . '/../../../public/pendaftaran_wajah.js';

    protected array $user;
    protected MahasiswaModel $model;

    public function __construct(array $user, MahasiswaModel $model)
    {
        $this->user = $user;
        $this->model = $model;
    }

    protected function flash(string $pesan, string $tipe, string $menu): void
    {
        $_SESSION['flash_mhs'] = ['pesan' => $pesan, 'tipe' => $tipe];
        header('Location: dashboard.php?menu=' . urlencode($menu));
        exit;
    }

    protected function render(array $data, string $menuAktif): void
    {
        $profil = $this->model->profil();
        $kelasDiikuti = $this->model->kelasDiikuti();
        $wajahBelum = $profil !== null && empty($profil['sudah_wajah']);

        $flash = $_SESSION['flash_mhs'] ?? null;
        unset($_SESSION['flash_mhs']);

        $bersama = [
            'user'          => $this->user,
            'namaUser'      => (string)($this->user['nama'] ?? ''),
            'menuAktif'     => $menuAktif,
            'profil'        => $profil,
            'kelasDiikuti'  => $kelasDiikuti,
            'wajahBelum'    => $wajahBelum,
            'flash'         => $flash,
            'dbError'       => $this->model->galat(),
            'riwayat'       => [],
            'hariIni'       => [],
            'hitung'        => ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0],
            'izinTersedia'  => false,
            'pertemuanIzin' => [],
            'riwayatIzin'   => [],
            'errDaftar'     => '',
            'tampilKamera'  => $menuAktif === 'wajah' && $wajahBelum && is_file(self::FILE_DAFTAR_WAJAH),
            'configDaftar'  => ['csrf' => (string)$_SESSION['csrf']],
            'fileKamera'    => __DIR__ . '/../../view/absensi/_kamera.php',
            'urlLogout'     => 'logout.php',
            'asset'         => [
                'css'       => '../../public/mahasiswa.css',
                'css_wajah' => '../../public/style.css',
                'js'        => '../../public/mahasiswa.js',
                'face_api'  => 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.12/dist/face-api.js',
                'face_scan' => '../../public/face-scan.js',
                'js_daftar' => '../../public/pendaftaran_wajah.js',
            ],
        ];

        $this->muat(__DIR__ . '/../../view/mahasiswa/dashboard_mahasiswa_view.php', array_merge($bersama, $data));
    }

    private function muat(string $berkas, array $data): void
    {
        extract($data, EXTR_SKIP);
        require $berkas;
    }
}
