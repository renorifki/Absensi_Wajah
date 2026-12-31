<?php
class RekapAbsensiController
{
    private RekapAbsensi $model;
    private string $idDosen;

    public function __construct(PDO $pdo, array $user)
    {
        $this->model = new RekapAbsensi($pdo);
        $this->idDosen = (string)($user['id'] ?? '');
    }

    public function index(string $idPertemuan): array
    {
        $detailPertemuan = null;
        $detailRekap = [];

        if ($idPertemuan !== '') {
            $detailPertemuan = $this->model->pertemuan($this->idDosen, $idPertemuan);
            if ($detailPertemuan !== null) {
                $detailRekap = $this->model->rekapDetail((string)$detailPertemuan['id_pertemuan']);
            }
        }

        return [
            'rekapPertemuan'  => $this->model->rekapPertemuan($this->idDosen),
            'detailPertemuan' => $detailPertemuan,
            'detailRekap'     => $detailRekap,
        ];
    }
}
