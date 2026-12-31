<?php
class Laporan extends Model
{
    public function rekap(array $filter, int $batas): array
    {
        $syarat = [];
        $par = [];
        if (($filter['dari'] ?? '') !== '') {
            $syarat[] = 'pk.tanggal_pertemuan::date >= ?';
            $par[] = $filter['dari'];
        }
        if (($filter['sampai'] ?? '') !== '') {
            $syarat[] = 'pk.tanggal_pertemuan::date <= ?';
            $par[] = $filter['sampai'];
        }
        if (($filter['matkul'] ?? '') !== '') {
            $syarat[] = 'mk.id_matkul::text = ?';
            $par[] = $filter['matkul'];
        }
        $where = $syarat ? 'WHERE ' . implode(' AND ', $syarat) : '';

        return $this->semua(
            "SELECT pk.id_pertemuan, pk.tanggal_pertemuan, mk.nama_matkul, pd.nama_personal AS nama_dosen,
                    COUNT(*) FILTER (WHERE LOWER(r.status_kehadiran) = 'hadir') AS hadir,
                    COUNT(*) FILTER (WHERE LOWER(r.status_kehadiran) = 'izin')  AS izin,
                    COUNT(*) FILTER (WHERE LOWER(r.status_kehadiran) = 'sakit') AS sakit,
                    COUNT(*) FILTER (WHERE LOWER(r.status_kehadiran) = 'alpha') AS alpha
             FROM pertemuan_kuliah pk
             JOIN pengampu p ON p.id_pengampu = pk.id_pengampu
             JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
             LEFT JOIN dosen d ON d.id_dosen = p.id_dosen
             LEFT JOIN personal pd ON pd.id_personal = d.id_personal
             LEFT JOIN rekap_absensi r ON r.id_pertemuan = pk.id_pertemuan
             $where
             GROUP BY pk.id_pertemuan, pk.tanggal_pertemuan, pk.jam_mulai, mk.nama_matkul, pd.nama_personal
             ORDER BY pk.tanggal_pertemuan DESC, pk.jam_mulai DESC
             LIMIT " . (int)$batas,
            $par
        );
    }

    public function infoPertemuan(string $idPertemuan): ?array
    {
        return $this->satu(
            "SELECT pk.tanggal_pertemuan, mk.nama_matkul, pd.nama_personal AS nama_dosen
             FROM pertemuan_kuliah pk
             JOIN pengampu p ON p.id_pengampu = pk.id_pengampu
             JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
             LEFT JOIN dosen d ON d.id_dosen = p.id_dosen
             LEFT JOIN personal pd ON pd.id_personal = d.id_personal
             WHERE pk.id_pertemuan::text = ?",
            [$idPertemuan]
        );
    }

    public function detail(string $idPertemuan): array
    {
        return $this->semua(
            "SELECT r.nim_mahasiswa AS nim, ps.nama_personal AS nama, r.status_kehadiran
             FROM rekap_absensi r
             LEFT JOIN mahasiswa m ON m.nim_mahasiswa = r.nim_mahasiswa
             LEFT JOIN personal ps ON ps.id_personal = m.id_personal
             WHERE r.id_pertemuan::text = ?
             ORDER BY r.nim_mahasiswa",
            [$idPertemuan]
        );
    }

    public function daftarMatkul(): array
    {
        return $this->semua('SELECT id_matkul, nama_matkul FROM mata_kuliah ORDER BY nama_matkul');
    }
}
