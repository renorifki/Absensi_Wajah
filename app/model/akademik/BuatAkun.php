<?php
class BuatAkun extends Model
{
    public function daftarFakultas(): array
    {
        return $this->semua('SELECT id_fakultas, nama_fakultas FROM fakultas ORDER BY nama_fakultas');
    }

    public function simpan(array $isian, string $password): array
    {
        $mahasiswa = $isian['peran'] === 'Mahasiswa';
        $galat = [];

        try {
            $this->pdo->beginTransaction();
            $this->pdo->exec('LOCK TABLE personal, akun_pengguna, peran_pengguna, '
                           . ($mahasiswa ? 'mahasiswa' : 'dosen') . ' IN SHARE ROW EXCLUSIVE MODE');

            $email = mb_strtolower($isian['email']);

            if ($this->ada('SELECT 1 FROM akun_pengguna WHERE LOWER(email) = ?', [$email])) {
                $galat[] = 'Email sudah dipakai akun lain.';
            }
            if ($mahasiswa && $this->ada('SELECT 1 FROM mahasiswa WHERE nim_mahasiswa = ?', [(int)$isian['nim']])) {
                $galat[] = 'NIM sudah terdaftar.';
            }

            $peran = $this->satu('SELECT id_peran FROM peran WHERE LOWER(peran) = ?', [mb_strtolower($isian['peran'])]);
            if ($peran === null) {
                $galat[] = 'Peran "' . $isian['peran'] . '" belum ada di tabel peran.';
            }

            if ($galat) {
                $this->pdo->rollBack();
                return $galat;
            }

            $idPersonal = $this->sisipBaris('personal', 'id_personal', ['nama_personal' => $isian['nama']]);
            if ($idPersonal < 1) {
                throw new PDOException('id_personal tidak terbaca setelah INSERT.');
            }

            $this->sisipBaris('akun_pengguna', 'id_akun', [
                'email'       => $email,
                'password'    => password_hash($password, PASSWORD_DEFAULT),
                'id_personal' => $idPersonal,
                'status_akun' => 'aktif',
            ]);

            $this->sisipBaris('peran_pengguna', 'id_peran_pengguna', [
                'id_peran'    => (int)$peran['id_peran'],
                'id_personal' => $idPersonal,
            ]);

            if ($mahasiswa) {
                $this->pdo->prepare('INSERT INTO mahasiswa (nim_mahasiswa, id_fakultas, id_personal) VALUES (?, ?, ?)')
                    ->execute([(int)$isian['nim'], $isian['fakultas'], $idPersonal]);
            } else {
                $this->pdo->prepare('INSERT INTO dosen (id_dosen, id_personal, status) VALUES (?, ?, true)')
                    ->execute([$this->idDosenBerikut(), $idPersonal]);
            }

            $this->pdo->commit();
            return [];
        } catch (PDOException $ex) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $ex;
        }
    }

    private function kolomOtomatis(string $tabel, string $kolom): ?bool
    {
        $q = $this->pdo->prepare(
            "SELECT (column_default IS NOT NULL OR is_identity = 'YES')
               FROM information_schema.columns
              WHERE table_schema = ANY (current_schemas(false)) AND table_name = ? AND column_name = ?
              LIMIT 1"
        );
        $q->execute([$tabel, $kolom]);
        $baris = $q->fetch(PDO::FETCH_NUM);
        return $baris === false ? null : (bool)$baris[0];
    }

    private function sisipBaris(string $tabel, string $kolomId, array $nilai): int
    {
        $otomatis = $this->kolomOtomatis($tabel, $kolomId);
        if ($otomatis === false) {
            $berikut = (int)$this->pdo->query("SELECT COALESCE(MAX($kolomId), 0) + 1 FROM $tabel")->fetchColumn();
            $nilai = [$kolomId => $berikut] + $nilai;
        }
        $kolom = implode(', ', array_keys($nilai));
        $tanda = implode(', ', array_fill(0, count($nilai), '?'));
        $kembali = $otomatis === null ? '' : " RETURNING $kolomId";
        $q = $this->pdo->prepare("INSERT INTO $tabel ($kolom) VALUES ($tanda)$kembali");
        $q->execute(array_values($nilai));
        return $otomatis === null ? 0 : (int)$q->fetchColumn();
    }

    private function idDosenBerikut(): string
    {
        $awalan = 'DSN';
        $lebar = 3;
        $maks = 0;
        foreach ($this->pdo->query('SELECT id_dosen FROM dosen')->fetchAll(PDO::FETCH_COLUMN) as $id) {
            if (preg_match('/^(\D*)(\d+)$/', (string)$id, $m) && (int)$m[2] >= $maks) {
                $awalan = $m[1];
                $lebar = strlen($m[2]);
                $maks = (int)$m[2];
            }
        }
        return $awalan . str_pad((string)($maks + 1), $lebar, '0', STR_PAD_LEFT);
    }
}
