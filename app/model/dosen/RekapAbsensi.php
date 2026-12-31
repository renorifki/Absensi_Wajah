<?php
class RekapAbsensi extends Model
{
    public function rekapPertemuan(string $idDosen): array
    {
        return $this->ambil(
            "SELECT pk.id_pertemuan, pk.tanggal_pertemuan, pk.jam_mulai, mk.nama_matkul,
                    COUNT(*) FILTER (WHERE LOWER(r.status_kehadiran) = 'hadir') AS hadir,
                    COUNT(*) FILTER (WHERE LOWER(r.status_kehadiran) = 'izin')  AS izin,
                    COUNT(*) FILTER (WHERE LOWER(r.status_kehadiran) = 'sakit') AS sakit,
                    COUNT(*) FILTER (WHERE LOWER(r.status_kehadiran) = 'alpha') AS alpha
             FROM pengampu p
             JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
             JOIN pertemuan_kuliah pk ON pk.id_pengampu = p.id_pengampu
             LEFT JOIN rekap_absensi r ON r.id_pertemuan = pk.id_pertemuan
             WHERE p.id_dosen = ?
             GROUP BY pk.id_pertemuan, pk.tanggal_pertemuan, pk.jam_mulai, mk.nama_matkul
             ORDER BY pk.tanggal_pertemuan DESC, pk.jam_mulai DESC",
            [$idDosen]
        );
    }

    public function pertemuan(string $idDosen, string $idPertemuan): ?array
    {
        $baris = $this->ambil(
            "SELECT pk.id_pertemuan, pk.tanggal_pertemuan, mk.nama_matkul
             FROM pengampu p
             JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
             JOIN pertemuan_kuliah pk ON pk.id_pengampu = p.id_pengampu
             WHERE p.id_dosen = ? AND CAST(pk.id_pertemuan AS text) = ?",
            [$idDosen, $idPertemuan]
        );
        return $baris[0] ?? null;
    }

    public function rekapDetail(string $idPertemuan): array
    {
        return $this->ambil(
            "SELECT m.nim_mahasiswa, ps.nama_personal AS nama_mahasiswa, r.waktu_hadir, r.status_kehadiran
             FROM rekap_absensi r
             JOIN mahasiswa m ON m.nim_mahasiswa = r.nim_mahasiswa
             JOIN personal ps ON ps.id_personal = m.id_personal
             WHERE r.id_pertemuan = ?
             ORDER BY ps.nama_personal",
            [$idPertemuan]
        );
    }
}
