<?php
if (!defined('DASHBOARD_OK')) { exit; }

class MahasiswaModel
{
    private PDO $pdo;
    private $nim;
    private string $galat = '';

    public function __construct(PDO $pdo, $nim)
    {
        $this->pdo = $pdo;
        $this->nim = $nim;
    }

    public function galat(): string
    {
        return $this->galat;
    }

    private function ambil(string $sql, array $params = []): array
    {
        try {
            $st = $this->pdo->prepare($sql);
            $st->execute($params);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $this->galat = 'Sebagian data tidak dapat dimuat saat ini. Silakan coba lagi.';
            return [];
        }
    }


    public function profil(): ?array
    {
        $rows = $this->ambil(
            "SELECT m.nim_mahasiswa, m.id_fakultas, f.nama_fakultas, p.nama_prodi,
                    (m.face_template LIKE '[%') AS sudah_wajah
             FROM mahasiswa m
             LEFT JOIN fakultas f ON f.id_fakultas = m.id_fakultas
             LEFT JOIN prodi p ON p.id_prodi = f.id_prodi
             WHERE m.nim_mahasiswa = ?",
            [$this->nim]
        );
        return $rows[0] ?? null;
    }

    public function kelasDiikuti(): array
    {
        return $this->ambil(
            "SELECT mk.nama_matkul, pd.nama_personal AS nama_dosen
             FROM peserta_kuliah pq
             JOIN pengampu pg ON pg.id_pengampu = pq.id_pengampu
             JOIN mata_kuliah mk ON mk.id_matkul = pg.id_matkul
             LEFT JOIN dosen d ON d.id_dosen = pg.id_dosen
             LEFT JOIN personal pd ON pd.id_personal = d.id_personal
             WHERE pq.nim_mahasiswa = ? AND pq.status = true
             ORDER BY mk.nama_matkul",
            [$this->nim]
        );
    }


    public function riwayatKehadiran(): array
    {
        return $this->ambil(
            "SELECT r.waktu_hadir, r.status_kehadiran, pk.id_pertemuan, pk.tanggal_pertemuan, mk.nama_matkul
             FROM rekap_absensi r
             LEFT JOIN pertemuan_kuliah pk ON pk.id_pertemuan = r.id_pertemuan
             LEFT JOIN pengampu pg ON pg.id_pengampu = pk.id_pengampu
             LEFT JOIN mata_kuliah mk ON mk.id_matkul = pg.id_matkul
             WHERE r.nim_mahasiswa = ?
             ORDER BY r.waktu_hadir DESC",
            [$this->nim]
        );
    }

    public function presensiHariIni(): array
    {
        return $this->ambil(
            "SELECT mk.nama_matkul, r.status_kehadiran, to_char(r.waktu_hadir, 'HH24:MI') AS jam
             FROM rekap_absensi r
             LEFT JOIN pertemuan_kuliah pk ON pk.id_pertemuan = r.id_pertemuan
             LEFT JOIN pengampu pg ON pg.id_pengampu = pk.id_pengampu
             LEFT JOIN mata_kuliah mk ON mk.id_matkul = pg.id_matkul
             WHERE r.nim_mahasiswa = ? AND CAST(r.waktu_hadir AS date) = CURRENT_DATE
             ORDER BY r.waktu_hadir DESC",
            [$this->nim]
        );
    }


    public function tabelIzinAda(): bool
    {
        $cek = $this->ambil("SELECT to_regclass('public.pengajuan_izin') IS NOT NULL AS ada");
        return !empty($cek[0]['ada']);
    }

    public function pertemuanUntukIzin(): array
    {
        return $this->ambil(
            "SELECT pk.id_pertemuan, pk.tanggal_pertemuan, pk.jam_mulai, mk.nama_matkul
             FROM pertemuan_kuliah pk
             JOIN pengampu pg ON pg.id_pengampu = pk.id_pengampu
             JOIN mata_kuliah mk ON mk.id_matkul = pg.id_matkul
             JOIN peserta_kuliah pq ON pq.id_pengampu = pk.id_pengampu AND pq.nim_mahasiswa = ? AND pq.status = true
             WHERE pk.tanggal_pertemuan >= CURRENT_DATE
             ORDER BY pk.tanggal_pertemuan, pk.jam_mulai",
            [$this->nim]
        );
    }

    public function riwayatIzin(): array
    {
        return $this->ambil(
            "SELECT iz.jenis, iz.keterangan, iz.status, iz.tgl_ajuan, pk.tanggal_pertemuan, mk.nama_matkul
             FROM pengajuan_izin iz
             LEFT JOIN pertemuan_kuliah pk ON CAST(pk.id_pertemuan AS text) = CAST(iz.id_pertemuan AS text)
             LEFT JOIN pengampu pg ON pg.id_pengampu = pk.id_pengampu
             LEFT JOIN mata_kuliah mk ON mk.id_matkul = pg.id_matkul
             WHERE iz.nim_mahasiswa = ?
             ORDER BY iz.tgl_ajuan DESC",
            [$this->nim]
        );
    }


    public function pertemuanBisaDiajukan(string $idPertemuan): bool
    {
        $c = $this->pdo->prepare(
            "SELECT 1
             FROM pertemuan_kuliah pk
             JOIN peserta_kuliah pq ON pq.id_pengampu = pk.id_pengampu AND pq.nim_mahasiswa = ? AND pq.status = true
             WHERE CAST(pk.id_pertemuan AS text) = ? AND pk.tanggal_pertemuan >= CURRENT_DATE"
        );
        $c->execute([$this->nim, $idPertemuan]);
        return (bool)$c->fetchColumn();
    }

    public function sudahAdaPengajuan(string $idPertemuan): bool
    {
        $d = $this->pdo->prepare(
            "SELECT 1 FROM pengajuan_izin
             WHERE nim_mahasiswa = ? AND CAST(id_pertemuan AS text) = ? AND status IN ('menunggu', 'disetujui')"
        );
        $d->execute([$this->nim, $idPertemuan]);
        return (bool)$d->fetchColumn();
    }

    public function sudahTercatat(string $idPertemuan): bool
    {
        $t = $this->pdo->prepare(
            "SELECT 1 FROM rekap_absensi
             WHERE nim_mahasiswa = ? AND CAST(id_pertemuan AS text) = ?"
        );
        $t->execute([$this->nim, $idPertemuan]);
        return (bool)$t->fetchColumn();
    }

    public function simpanPengajuan(string $idPertemuan, string $jenis, string $keterangan): void
    {
        $i = $this->pdo->prepare(
            "INSERT INTO pengajuan_izin (id_pertemuan, nim_mahasiswa, jenis, keterangan)
             VALUES (?, ?, ?, ?)"
        );
        $i->execute([$idPertemuan, $this->nim, $jenis, $keterangan]);
    }
}
