<?php
class IzinController extends BaseController
{
    public function index(): void
    {
        $tersedia = $this->model->tabelIzinAda();

        $this->render([
            'izinTersedia'  => $tersedia,
            'pertemuanIzin' => $tersedia ? $this->model->pertemuanUntukIzin() : [],
            'riwayatIzin'   => $tersedia ? $this->model->riwayatIzin() : [],
        ], 'izin');
    }

    public function tanganiPost(string $menuAktif): void
    {
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || !hash_equals((string)$_SESSION['csrf'], $token)) {
            $this->flash('Sesi tidak valid. Muat ulang halaman lalu coba lagi.', 'err', 'izin');
        }

        if (($_POST['aksi'] ?? '') === 'izin_ajukan') {
            $this->ajukan();
        }

        $this->flash('Aksi tidak dikenal.', 'err', $menuAktif);
    }

    private function ajukan(): void
    {
        $idPert = trim((string)($_POST['id_pertemuan'] ?? ''));
        $jenis = (string)($_POST['jenis'] ?? '');
        $ket = trim((string)preg_replace('/\s+/u', ' ', (string)($_POST['keterangan'] ?? '')));

        if ($idPert === '' || strlen($idPert) > 64 || !in_array($jenis, ['izin', 'sakit'], true)) {
            $this->flash('Pilih pertemuan dan jenis pengajuan.', 'err', 'izin');
        }
        $panjang = mb_strlen($ket, 'UTF-8');
        if ($panjang < 3 || $panjang > 300) {
            $this->flash('Keterangan harus 3-300 karakter.', 'err', 'izin');
        }

        try {
            if (!$this->model->pertemuanBisaDiajukan($idPert)) {
                $this->flash('Pertemuan tidak valid atau sudah lewat.', 'err', 'izin');
            }
            if ($this->model->sudahAdaPengajuan($idPert)) {
                $this->flash('Pertemuan ini sudah punya pengajuan yang menunggu atau sudah disetujui.', 'err', 'izin');
            }
            if ($this->model->sudahTercatat($idPert)) {
                $this->flash('Kehadiran pada pertemuan ini sudah tercatat.', 'err', 'izin');
            }
            $this->model->simpanPengajuan($idPert, $jenis, $ket);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            if ($ex->getCode() === '23505') {
                $this->flash('Pengajuan untuk pertemuan ini sudah ada.', 'err', 'izin');
            }
            $this->flash('Pengajuan gagal disimpan. Pastikan tabel pengajuan_izin sudah dibuat.', 'err', 'izin');
        }

        $this->flash('Pengajuan terkirim. Menunggu persetujuan dosen.', 'ok', 'izin');
    }
}
