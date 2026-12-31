<?php
class BuatAbsensiController
{
    private BuatAbsensi $model;
    private string $idDosen;

    public function __construct(PDO $pdo, array $user)
    {
        $this->model = new BuatAbsensi($pdo);
        $this->idDosen = (string)($user['id'] ?? '');
    }

    public function index(): array
    {
        $mulai = date('H:i');
        $selesai = date('H:i', strtotime('+2 hours'));
        if ($selesai <= $mulai) {
            $selesai = '23:59';
        }

        return [
            'matkulDiampu'  => $this->model->matkulDiampu($this->idDosen),
            'ruanganList'   => $this->model->ruanganAktif(),
            'daftarAbsensi' => $this->model->daftarAbsensi($this->idDosen),
            'defTanggal'    => date('Y-m-d'),
            'defMulai'      => $mulai,
            'defSelesai'    => $selesai,
        ];
    }

    public function buka(array $in): array
    {
        $idPengampu = $this->teks($in['id_pengampu'] ?? '');
        $ruang      = $this->teks($in['kode_ruangan'] ?? '');
        $tgl        = $this->teks($in['tanggal'] ?? '');
        $mulai      = $this->teks($in['jam_mulai'] ?? '');
        $selesai    = $this->teks($in['jam_selesai'] ?? '');

        $d = DateTime::createFromFormat('Y-m-d', $tgl);
        $tglValid = $d && $d->format('Y-m-d') === $tgl;
        $jamRegex = '/^([01]\d|2[0-3]):[0-5]\d$/';

        if ($idPengampu === '' || $ruang === '' || !$tglValid
            || !preg_match($jamRegex, $mulai) || !preg_match($jamRegex, $selesai)) {
            return ['ok' => false, 'pesan' => 'Mata kuliah, ruangan, tanggal, dan jam wajib diisi dengan benar.'];
        }
        if ($tgl < date('Y-m-d')) {
            return ['ok' => false, 'pesan' => 'Tanggal pertemuan tidak boleh sebelum hari ini.'];
        }
        if ($selesai <= $mulai) {
            return ['ok' => false, 'pesan' => 'Jam selesai harus lebih besar dari jam mulai.'];
        }

        try {
            if (!$this->model->pengampuValid($this->idDosen, $idPengampu)) {
                return ['ok' => false, 'pesan' => 'Mata kuliah tidak valid untuk Anda.'];
            }
            if (!$this->model->ruanganValid($ruang)) {
                return ['ok' => false, 'pesan' => 'Ruangan tidak valid.'];
            }
            if ($this->model->bentrok($ruang, $tgl, $mulai, $selesai)) {
                return ['ok' => false, 'pesan' => 'Ruangan sudah dipakai pertemuan lain pada tanggal dan jam tersebut.'];
            }
            $idBaru = $this->model->buat($idPengampu, $ruang, $tgl, $mulai, $selesai);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return ['ok' => false, 'pesan' => 'Terjadi kesalahan pada server. Silakan coba lagi.'];
        }

        if ($idBaru === null) {
            return ['ok' => false, 'pesan' => 'Gagal membuat absensi. Silakan coba lagi.'];
        }
        return ['ok' => true, 'pesan' => "Absensi berhasil dibuat ($idBaru). Mahasiswa dapat presensi mulai 15 menit sebelum jam mulai."];
    }

    private function teks($nilai): string
    {
        return is_string($nilai) ? trim($nilai) : '';
    }
}
