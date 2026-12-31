<?php
class TutupAbsensiController
{
    private TutupAbsensi $model;
    private string $idDosen;

    public function __construct(PDO $pdo, array $user)
    {
        $this->model = new TutupAbsensi($pdo);
        $this->idDosen = (string)($user['id'] ?? '');
    }

    public function index(): array
    {
        return ['sesiBuka' => $this->model->sesiBuka($this->idDosen)];
    }

    public function tutup(string $idPertemuan): array
    {
        try {
            $ok = $this->model->tutup($this->idDosen, $idPertemuan);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return ['ok' => false, 'pesan' => 'Terjadi kesalahan pada server. Silakan coba lagi.'];
        }
        return [
            'ok'    => $ok,
            'pesan' => $ok ? 'Absensi berhasil ditutup.' : 'Absensi tidak ditemukan atau sudah ditutup.',
        ];
    }
}
