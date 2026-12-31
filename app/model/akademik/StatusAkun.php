<?php
class StatusAkun extends Model
{
    public function daftar(string $status, string $cari): array
    {
        $sql = "SELECT a.id_personal, ps.nama_personal AS nama, a.email, m.nim_mahasiswa AS nim,
                       string_agg(DISTINCT pr.peran, ', ') AS peran
                FROM akun_pengguna a
                JOIN personal ps       ON ps.id_personal = a.id_personal
                JOIN peran_pengguna pp ON pp.id_personal = a.id_personal
                JOIN peran pr          ON pr.id_peran = pp.id_peran
                LEFT JOIN mahasiswa m  ON m.id_personal = a.id_personal
                WHERE LOWER(a.status_akun) = ?";
        $par = [$status];
        if ($cari !== '') {
            $sql .= " AND (ps.nama_personal ILIKE ? OR a.email ILIKE ? OR m.nim_mahasiswa::text ILIKE ?)";
            $kata = '%' . addcslashes($cari, '%_\\') . '%';
            array_push($par, $kata, $kata, $kata);
        }
        $sql .= " GROUP BY a.id_personal, ps.nama_personal, a.email, m.nim_mahasiswa
                  HAVING bool_and(LOWER(pr.peran) <> 'akademik')
                  ORDER BY ps.nama_personal LIMIT 100";
        return $this->semua($sql, $par);
    }

    public function ubah(int $idPersonal, string $dari, string $ke): bool
    {
        try {
            $this->pdo->beginTransaction();

            $q = $this->pdo->prepare(
                "UPDATE akun_pengguna SET status_akun = ?
                 WHERE id_personal = ? AND LOWER(status_akun) = ?
                   AND NOT EXISTS (SELECT 1 FROM peran_pengguna pp
                                   JOIN peran pr ON pr.id_peran = pp.id_peran
                                   WHERE pp.id_personal = akun_pengguna.id_personal
                                     AND LOWER(pr.peran) = 'akademik')"
            );
            $q->execute([$ke, $idPersonal, $dari]);
            $berubah = $q->rowCount() > 0;

            if ($berubah) {
                $statusDosen = $ke === 'aktif' ? 'true' : 'false';
                $this->pdo->prepare("UPDATE dosen SET status = $statusDosen WHERE id_personal = ?")
                    ->execute([$idPersonal]);
            }

            $this->pdo->commit();
            return $berubah;
        } catch (PDOException $ex) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $ex;
        }
    }
}
