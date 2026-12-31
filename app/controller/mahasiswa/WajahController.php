<?php
class WajahController extends BaseController
{
    public function index(): void
    {
        $pesan = $_SESSION['flash_daftar']['pesan'] ?? '';
        unset($_SESSION['flash_daftar']);
        $errDaftar = is_string($pesan) ? $pesan : '';

        if (!is_file(self::FILE_DAFTAR_WAJAH)) {
            $errDaftar = 'Pendaftaran wajah belum tersedia: file public/pendaftaran_wajah.js tidak ditemukan.';
        }

        $this->render(['errDaftar' => $errDaftar], 'wajah');
    }
}
