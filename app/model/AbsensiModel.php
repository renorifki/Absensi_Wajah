<?php
class AbsensiModel
{
    private const SYARAT_BERLANGSUNG = "pk.status = true
              AND pk.tanggal_pertemuan = CURRENT_DATE
              AND LOCALTIME BETWEEN pk.jam_mulai - INTERVAL '15 minutes' AND pk.jam_selesai";

    private PDO $pdo;
    private bool $siap = false;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function db(): PDO
    {
        if (!$this->siap) {
            $this->pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
            $this->siap = true;
        }
        return $this->pdo;
    }

    public function daftarPertemuanAktif(): array
    {
        $sql = "SELECT pk.id_pertemuan, pk.id_pengampu, pk.jam_mulai, pk.jam_selesai, pk.kode_ruangan, mk.nama_matkul
                FROM pertemuan_kuliah pk
                JOIN pengampu p ON p.id_pengampu = pk.id_pengampu
                JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
                WHERE " . self::SYARAT_BERLANGSUNG . "
                ORDER BY pk.jam_mulai";
        return $this->db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cariPertemuanAktif(string $idPertemuan): ?array
    {
        $sql = "SELECT pk.id_pertemuan, pk.id_pengampu, pk.jam_mulai, pk.jam_selesai, pk.kode_ruangan,
                       mk.nama_matkul, pd.nama_personal AS nama_dosen
                FROM pertemuan_kuliah pk
                JOIN pengampu p ON p.id_pengampu = pk.id_pengampu
                JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
                LEFT JOIN dosen d ON d.id_dosen = p.id_dosen
                LEFT JOIN personal pd ON pd.id_personal = d.id_personal
                WHERE pk.id_pertemuan = ? AND " . self::SYARAT_BERLANGSUNG;
        $st = $this->db()->prepare($sql);
        $st->execute([$idPertemuan]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function daftarMahasiswaBerwajah(string $idPengampu): array
    {
        $sql = "SELECT m.nim_mahasiswa, ps.nama_personal AS nama_mahasiswa, m.face_template,
                       EXISTS (SELECT 1 FROM peserta_kuliah pq
                                WHERE pq.nim_mahasiswa = m.nim_mahasiswa
                                  AND pq.id_pengampu = ? AND pq.status = true) AS peserta
                FROM mahasiswa m
                JOIN personal ps ON ps.id_personal = m.id_personal
                WHERE m.status = true AND m.face_template LIKE '[%'";
        $st = $this->db()->prepare($sql);
        $st->execute([$idPengampu]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cariKehadiran($nim, string $idPertemuan): ?array
    {
        $st = $this->db()->prepare(
            "SELECT to_char(waktu_hadir, 'HH24:MI') AS waktu, status_kehadiran AS keterangan
             FROM rekap_absensi
             WHERE nim_mahasiswa = ? AND id_pertemuan = ?"
        );
        $st->execute([$nim, $idPertemuan]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function catatHadir($nim, string $idPertemuan): ?string
    {
        try {
            $st = $this->db()->prepare(
                "INSERT INTO rekap_absensi (nim_mahasiswa, waktu_hadir, status_kehadiran, id_pertemuan)
                 VALUES (?, NOW(), 'hadir', ?)
                 RETURNING to_char(waktu_hadir, 'HH24:MI')"
            );
            $st->execute([$nim, $idPertemuan]);
            return (string) $st->fetchColumn();
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23505') {
                return null;
            }
            throw $ex;
        }
    }
}
