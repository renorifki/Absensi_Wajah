<?php
class HasilAbsensiController extends BaseController
{
    public function index(): void
    {
        $riwayat = $this->model->riwayatKehadiran();
        $hitung = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
        foreach ($riwayat as $r) {
            $status = strtolower((string)$r['status_kehadiran']);
            if (isset($hitung[$status])) {
                $hitung[$status]++;
            }
        }

        $this->render([
            'riwayat' => $riwayat,
            'hariIni' => $this->model->presensiHariIni(),
            'hitung'  => $hitung,
        ], 'hasil');
    }
}
