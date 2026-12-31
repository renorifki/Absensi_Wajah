<?php
class BuatAkunController extends BaseController
{
    public const PERAN_BOLEH = ['Mahasiswa', 'Dosen'];

    private BuatAkun $model;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->model = new BuatAkun($pdo);
    }

    public function index(array $post = []): array
    {
        return [
            'isian'    => $this->isianDari($post),
            'fakultas' => $this->model->daftarFakultas(),
            'galat'    => [],
        ];
    }

    public function simpan(array $post): array
    {
        $isian = $this->isianDari($post);
        $fakultas = $this->model->daftarFakultas();
        $password = (isset($post['password']) && is_string($post['password'])) ? $post['password'] : '';
        $mahasiswa = $isian['peran'] === 'Mahasiswa';
        $galat = [];

        if ($isian['nama'] === '' || mb_strlen($isian['nama']) > 100) {
            $galat[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
        }
        if (!filter_var($isian['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($isian['email']) > 100) {
            $galat[] = 'Email tidak valid.';
        }
        if (strlen($password) < 8) {
            $galat[] = 'Password awal minimal 8 karakter.';
        } elseif (strlen($password) > 72) {
            $galat[] = 'Password awal maksimal 72 karakter.';
        }
        if ($mahasiswa) {
            if (!ctype_digit($isian['nim']) || strlen($isian['nim']) > 10
                || (int)$isian['nim'] < 1 || (int)$isian['nim'] > 2147483647) {
                $galat[] = 'NIM harus berupa angka (maksimal 10 digit).';
            }
            $idFakultas = array_map('strval', array_column($fakultas, 'id_fakultas'));
            if (!in_array($isian['fakultas'], $idFakultas, true)) {
                $galat[] = 'Fakultas wajib dipilih.';
            }
        }

        if (!$galat) {
            try {
                $galat = $this->model->simpan($isian, $password);
            } catch (PDOException $ex) {
                error_log($ex->getMessage());
                $galat[] = 'Akun gagal dibuat. Silakan coba lagi.';
            }
        }

        return [
            'ok'       => !$galat,
            'pesan'    => 'Akun ' . $isian['peran'] . ' berhasil dibuat.',
            'isian'    => $isian,
            'fakultas' => $fakultas,
            'galat'    => $galat,
        ];
    }

    private function isianDari(array $post): array
    {
        $peran = self::isi($post, 'peran');
        return [
            'peran'    => in_array($peran, self::PERAN_BOLEH, true) ? $peran : 'Mahasiswa',
            'nama'     => self::isi($post, 'nama'),
            'nim'      => self::isi($post, 'nim'),
            'email'    => self::isi($post, 'email'),
            'fakultas' => self::isi($post, 'fakultas'),
        ];
    }
}
