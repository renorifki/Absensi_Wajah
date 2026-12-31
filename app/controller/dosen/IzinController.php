<?php
class IzinController
{
    private PengajuanIzin $model;
    private string $idDosen;

    public function __construct(PDO $pdo, array $user)
    {
        $this->model = new PengajuanIzin($pdo);
        $this->idDosen = (string)($user['id'] ?? '');
    }

    public function index(): array
    {
        $tersedia = $this->model->tersedia();
        $daftar = $tersedia ? $this->model->daftar($this->idDosen) : [];

        $menunggu = 0;
        foreach ($daftar as $z) {
            if ($z['status'] === 'menunggu') {
                $menunggu++;
            }
        }

        return [
            'izinTersedia' => $tersedia,
            'daftarIzin'   => $daftar,
            'jumlahIzin'   => $menunggu,
        ];
    }

    public function ubahStatus(string $idIzin, string $status): array
    {
        if (!in_array($status, ['disetujui', 'ditolak'], true)) {
            return ['ok' => false, 'pesan' => 'Status tidak valid.'];
        }
        try {
            $ok = $this->model->ubahStatus($this->idDosen, $idIzin, $status);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return ['ok' => false, 'pesan' => 'Terjadi kesalahan pada server. Silakan coba lagi.'];
        }
        return [
            'ok'    => $ok,
            'pesan' => $ok ? 'Pengajuan izin diperbarui.' : 'Pengajuan tidak ditemukan atau sudah diproses.',
        ];
    }
}
