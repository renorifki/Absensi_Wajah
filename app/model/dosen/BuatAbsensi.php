<?php
class BuatAbsensi extends Model
{
    public function matkulDiampu(string $idDosen): array
    {
        return $this->ambil(
            "SELECT p.id_pengampu, mk.nama_matkul
             FROM pengampu p
             JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
             WHERE p.id_dosen = ? AND p.status = true
             ORDER BY mk.nama_matkul",
            [$idDosen]
        );
    }

    public function ruanganAktif(): array
    {
        return $this->ambil(
            "SELECT kode_ruangan, jenis_ruangan, kapasitas
             FROM ruangan WHERE status = true ORDER BY kode_ruangan"
        );
    }

    public function daftarAbsensi(string $idDosen): array
    {
        return $this->ambil(
            "SELECT pk.id_pertemuan, pk.tanggal_pertemuan, pk.jam_mulai, pk.jam_selesai,
                    pk.kode_ruangan, pk.status, mk.nama_matkul,
                    (SELECT COUNT(*) FROM rekap_absensi r
                      WHERE r.id_pertemuan = pk.id_pertemuan AND LOWER(r.status_kehadiran) = 'hadir') AS jml_hadir
             FROM pengampu p
             JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
             JOIN pertemuan_kuliah pk ON pk.id_pengampu = p.id_pengampu
             WHERE p.id_dosen = ?
             ORDER BY pk.tanggal_pertemuan DESC, pk.jam_mulai DESC",
            [$idDosen]
        );
    }

    public function pengampuValid(string $idDosen, string $idPengampu): bool
    {
        return $this->ada(
            "SELECT 1 FROM pengampu WHERE id_pengampu = ? AND id_dosen = ? AND status = true",
            [$idPengampu, $idDosen]
        );
    }

    public function ruanganValid(string $kodeRuangan): bool
    {
        return $this->ada(
            "SELECT 1 FROM ruangan WHERE kode_ruangan = ? AND status = true",
            [$kodeRuangan]
        );
    }

    public function bentrok(string $kodeRuangan, string $tanggal, string $mulai, string $selesai): bool
    {
        return $this->ada(
            "SELECT 1 FROM pertemuan_kuliah
             WHERE kode_ruangan = ? AND tanggal_pertemuan = ? AND status = true
               AND jam_mulai < CAST(? AS time) AND jam_selesai > CAST(? AS time)",
            [$kodeRuangan, $tanggal, $selesai, $mulai]
        );
    }

    public function buat(string $idPengampu, string $kodeRuangan, string $tanggal, string $mulai, string $selesai): ?string
    {
        for ($i = 0; $i < 3; $i++) {
            $max = (int)$this->pdo->query(
                "SELECT COALESCE(MAX(CAST(SUBSTRING(id_pertemuan FROM 3) AS integer)), 0)
                 FROM pertemuan_kuliah WHERE id_pertemuan ~ '^PK[0-9]+$'"
            )->fetchColumn();
            $kandidat = 'PK' . str_pad((string)($max + 1), 2, '0', STR_PAD_LEFT);
            try {
                $ins = $this->pdo->prepare(
                    "INSERT INTO pertemuan_kuliah
                     (id_pertemuan, tanggal_pertemuan, jam_mulai, jam_selesai, kode_ruangan, id_pengampu, tgl_create, tgl_update, status)
                     VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), true)"
                );
                $ins->execute([$kandidat, $tanggal, $mulai, $selesai, $kodeRuangan, $idPengampu]);
                return $kandidat;
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23505') {
                    throw $ex;
                }
            }
        }
        return null;
    }
}
