<?php
class StatusAkunController extends BaseController
{
    private StatusAkun $model;
    private bool $beku;

    public function __construct(PDO $pdo, string $hal)
    {
        parent::__construct($pdo);
        $this->model = new StatusAkun($pdo);
        $this->beku = $hal === 'bekukan';
    }

    public function index(string $cari): array
    {
        return [
            'cari' => $cari,
            'akun' => $this->model->daftar($this->beku ? 'aktif' : 'beku', $cari),
        ];
    }

    public function ubah(string $idPersonal): array
    {
        $gagal = $this->beku ? 'Akun tidak dapat dibekukan.' : 'Akun tidak dapat diaktifkan.';

        if (!ctype_digit($idPersonal)) {
            return ['ok' => false, 'pesan' => $gagal];
        }

        try {
            $berubah = $this->model->ubah(
                (int)$idPersonal,
                $this->beku ? 'aktif' : 'beku',
                $this->beku ? 'beku' : 'aktif'
            );
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return ['ok' => false, 'pesan' => $this->beku ? 'Akun gagal dibekukan.' : 'Akun gagal diaktifkan.'];
        }

        if (!$berubah) {
            return ['ok' => false, 'pesan' => $gagal];
        }
        return ['ok' => true, 'pesan' => $this->beku ? 'Akun berhasil dibekukan.' : 'Akun berhasil diaktifkan.'];
    }
}
