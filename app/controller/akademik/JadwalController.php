<?php
class JadwalController extends BaseController
{
    public const HARI_KULIAH = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private Jadwal $model;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->model = new Jadwal($pdo);
    }

    public function isianKosong(): array
    {
        return [
            'id_jadwal'   => 0,
            'id_pengampu' => '',
            'hari'        => 'Senin',
            'jam_mulai'   => '',
            'jam_selesai' => '',
            'ruang'       => '',
            'kelas'       => '',
        ];
    }

    public function isianUbah(int $idJadwal): array
    {
        $isian = $this->isianKosong();
        if ($idJadwal > 0) {
            $lama = $this->model->cari($idJadwal);
            if ($lama !== null) {
                $lama['jam_mulai'] = substr((string)$lama['jam_mulai'], 0, 5);
                $lama['jam_selesai'] = substr((string)$lama['jam_selesai'], 0, 5);
                $isian = array_merge($isian, $lama);
            }
        }
        return $isian;
    }

    public function tampil(array $isian, array $galat): array
    {
        return [
            'isian'    => $isian,
            'galat'    => $galat,
            'hari'     => self::HARI_KULIAH,
            'jadwal'   => $this->model->daftar(),
            'pengampu' => $this->model->daftarPengampu(),
        ];
    }

    public function simpan(array $post): array
    {
        $isian = $this->isianKosong();
        foreach (array_keys($isian) as $k) {
            $isian[$k] = self::isi($post, $k);
        }
        $isian['id_jadwal'] = (int)$isian['id_jadwal'];

        $jam = '/^([01]\d|2[0-3]):[0-5]\d$/';
        $galat = [];

        if ($isian['id_pengampu'] === '') {
            $galat[] = 'Pilih mata kuliah dan dosen.';
        }
        if (!in_array($isian['hari'], self::HARI_KULIAH, true)) {
            $galat[] = 'Hari tidak dikenal.';
        }
        if (!preg_match($jam, $isian['jam_mulai']) || !preg_match($jam, $isian['jam_selesai'])) {
            $galat[] = 'Jam mulai dan jam selesai wajib diisi.';
        } elseif ($isian['jam_selesai'] <= $isian['jam_mulai']) {
            $galat[] = 'Jam selesai harus setelah jam mulai.';
        }
        if ($isian['ruang'] === '' || $isian['kelas'] === '') {
            $galat[] = 'Ruang dan kelas wajib diisi.';
        } elseif (mb_strlen($isian['ruang']) > 30 || mb_strlen($isian['kelas']) > 20) {
            $galat[] = 'Ruang maksimal 30 karakter dan kelas maksimal 20 karakter.';
        }

        $pesan = '';
        if (!$galat) {
            try {
                if (!$this->model->pengampuAda($isian['id_pengampu'])) {
                    $galat[] = 'Mata kuliah dan dosen yang dipilih tidak ditemukan.';
                } elseif ($this->model->bentrok($isian)) {
                    $galat[] = 'Jadwal bentrok: ruang, kelas, atau dosen sudah terpakai pada jam tersebut.';
                } elseif ($isian['id_jadwal'] > 0) {
                    if ($this->model->ubah($isian)) {
                        $pesan = 'Jadwal diperbarui.';
                    } else {
                        $galat[] = 'Jadwal tidak ditemukan.';
                    }
                } else {
                    $this->model->tambah($isian);
                    $pesan = 'Jadwal ditambahkan.';
                }
            } catch (PDOException $ex) {
                error_log($ex->getMessage());
                $galat[] = 'Jadwal gagal disimpan. Silakan coba lagi.';
            }
        }

        return ['ok' => $pesan !== '', 'pesan' => $pesan, 'isian' => $isian, 'galat' => $galat];
    }

    public function hapus(int $idJadwal): array
    {
        try {
            $terhapus = $this->model->hapus($idJadwal);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return ['ok' => false, 'pesan' => 'Jadwal tidak dapat dihapus, kemungkinan masih dipakai data lain.'];
        }
        return $terhapus
            ? ['ok' => true, 'pesan' => 'Jadwal dihapus.']
            : ['ok' => false, 'pesan' => 'Jadwal tidak ditemukan.'];
    }
}
