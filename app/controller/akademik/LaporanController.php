<?php
class LaporanController extends BaseController
{
    private Laporan $model;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->model = new Laporan($pdo);
    }

    public function index(array $get): array
    {
        $tanggal = function (string $t): string {
            $d = DateTime::createFromFormat('!Y-m-d', $t);
            return ($d && $d->format('Y-m-d') === $t) ? $t : '';
        };
        $filter = [
            'dari'   => $tanggal(self::isi($get, 'dari')),
            'sampai' => $tanggal(self::isi($get, 'sampai')),
            'matkul' => self::isi($get, 'matkul'),
        ];
        $hasil = [
            'filter'    => $filter,
            'pertemuan' => '',
            'info'      => null,
            'detail'    => [],
            'rekap'     => [],
            'matkul'    => [],
            'galat'     => [],
        ];

        $pertemuan = self::isi($get, 'pertemuan');
        if ($pertemuan !== '') {
            $info = $this->model->infoPertemuan($pertemuan);
            if ($info !== null) {
                $hasil['pertemuan'] = $pertemuan;
                $hasil['info'] = $info;
                $hasil['detail'] = $this->model->detail($pertemuan);
                return $hasil;
            }
            $hasil['galat'][] = 'Pertemuan tidak ditemukan.';
        }

        if ($filter['dari'] !== '' && $filter['sampai'] !== '' && $filter['dari'] > $filter['sampai']) {
            $hasil['galat'][] = 'Tanggal "Dari" tidak boleh setelah tanggal "Sampai".';
        } else {
            $hasil['rekap'] = $this->model->rekap($filter, 200);
        }
        $hasil['matkul'] = $this->model->daftarMatkul();

        return $hasil;
    }
}
