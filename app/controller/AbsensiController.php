<?php
require __DIR__ . '/../../config/config.php';
require __DIR__ . '/../model/AbsensiModel.php';

class AbsensiController
{
    private const AMBANG_JARAK = 0.5;

    private AbsensiModel $model;

    public function __construct(AbsensiModel $model)
    {
        $this->model = $model;
        define('ABSENSI_VIEW', true);
    }

    public function jalankan(): void
    {
        switch ($_GET['aksi'] ?? '') {
            case 'daftar': $this->apiDaftar();    break;
            case 'proses': $this->apiProses();    break;
            case 'scan':   $this->halamanScan();  break;
            default:       $this->halamanIndex();
        }
    }


    private function halamanIndex(): void
    {
        $user = $_SESSION['user'] ?? null;
        require __DIR__ . '/../view/absensi/index.php';
    }

    private function halamanScan(): void
    {
        $id = trim($_GET['pertemuan'] ?? '');
        if ($id === '') {
            header('Location: AbsensiController.php');
            exit;
        }

        $user    = $_SESSION['user'] ?? null;
        $kelas   = null;
        $dbError = '';
        try {
            $kelas = $this->model->cariPertemuanAktif($id);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $dbError = 'Data kelas tidak dapat dimuat saat ini. Silakan coba lagi.';
        }
        require __DIR__ . '/../view/absensi/scan.php';
    }


    private function keluarJson(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function apiDaftar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->keluarJson(['status' => 'error', 'pesan' => 'Metode tidak didukung.'], 405);
        }
        try {
            $list = [];
            foreach ($this->model->daftarPertemuanAktif() as $p) {
                $list[] = [
                    'id_pertemuan' => $p['id_pertemuan'],
                    'nama_matkul'  => $p['nama_matkul'],
                    'jam_mulai'    => substr($p['jam_mulai'], 0, 5),
                    'jam_selesai'  => substr($p['jam_selesai'], 0, 5),
                    'kode_ruangan' => $p['kode_ruangan'],
                ];
            }
            $this->keluarJson(['status' => 'ok', 'pertemuan' => $list]);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $this->keluarJson(['status' => 'error', 'pesan' => 'Terjadi kesalahan pada server. Silakan coba lagi.'], 500);
        }
    }

    private function apiProses(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->keluarJson(['status' => 'error', 'pesan' => 'Metode tidak didukung.'], 405);
        }

        $in          = json_decode(file_get_contents('php://input'), true);
        $idPertemuan = is_array($in) ? trim((string) ($in['id_pertemuan'] ?? '')) : '';
        $desc        = is_array($in) ? ($in['descriptor'] ?? null) : null;

        if ($idPertemuan === '' || !is_array($desc) || count($desc) !== 128) {
            $this->keluarJson(['status' => 'error', 'pesan' => 'Data pemindaian tidak valid.'], 400);
        }
        foreach ($desc as $v) {
            if (!is_int($v) && !is_float($v)) {
                $this->keluarJson(['status' => 'error', 'pesan' => 'Data pemindaian tidak valid.'], 400);
            }
        }
        $desc = array_values($desc);

        try {
            $pertemuan = $this->model->cariPertemuanAktif($idPertemuan);
            if (!$pertemuan) {
                $this->keluarJson(['status' => 'tidak_ada_pertemuan', 'pesan' => 'Tidak ada pertemuan yang sedang berlangsung.']);
            }

            [$terbaik, $jarak] = $this->cariWajahTerdekat(
                $desc,
                $this->model->daftarMahasiswaBerwajah($pertemuan['id_pengampu'])
            );

            if ($terbaik === null || $jarak > self::AMBANG_JARAK) {
                $this->keluarJson(['status' => 'tidak_dikenali', 'pesan' => 'Wajah tidak dikenali. Pastikan wajah sudah didaftarkan oleh akademik.']);
            }

            $dasar = [
                'nama'   => $terbaik['nama_mahasiswa'],
                'nim'    => $terbaik['nim_mahasiswa'],
                'matkul' => $pertemuan['nama_matkul'],
            ];

            if (!$terbaik['peserta']) {
                $this->keluarJson($dasar + [
                    'status' => 'bukan_peserta',
                    'pesan'  => 'Anda tidak terdaftar sebagai peserta mata kuliah ini.',
                ]);
            }

            $sudah = $this->model->cariKehadiran($terbaik['nim_mahasiswa'], $idPertemuan);
            if (!$sudah) {
                $waktu = $this->model->catatHadir($terbaik['nim_mahasiswa'], $idPertemuan);
                if ($waktu !== null) {
                    $this->keluarJson($dasar + ['status' => 'hadir', 'waktu' => $waktu]);
                }
                $sudah = $this->model->cariKehadiran($terbaik['nim_mahasiswa'], $idPertemuan);
            }

            $this->keluarJson($dasar + [
                'status'     => 'sudah_hadir',
                'waktu'      => $sudah['waktu'] ?? '',
                'keterangan' => $sudah['keterangan'] ?? '',
            ]);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $this->keluarJson(['status' => 'error', 'pesan' => 'Terjadi kesalahan pada server. Silakan coba lagi.'], 500);
        }
    }

    private function cariWajahTerdekat(array $desc, array $kandidat): array
    {
        $terbaik  = null;
        $jarakMin = INF;
        foreach ($kandidat as $r) {
            $t = json_decode($r['face_template'], true);
            if (!is_array($t) || count($t) !== 128) {
                continue;
            }
            $sum = 0.0;
            for ($i = 0; $i < 128; $i++) {
                $d    = (float) $t[$i] - (float) $desc[$i];
                $sum += $d * $d;
            }
            $jarak = sqrt($sum);
            if ($jarak < $jarakMin) {
                $jarakMin = $jarak;
                $terbaik  = $r;
            }
        }
        return [$terbaik, $jarakMin];
    }
}

(new AbsensiController(new AbsensiModel($pdo)))->jalankan();
