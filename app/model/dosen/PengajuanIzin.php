<?php
class PengajuanIzin extends Model
{
    public function tersedia(): bool
    {
        $baris = $this->ambil("SELECT to_regclass('public.pengajuan_izin') IS NOT NULL AS ada");
        return !empty($baris[0]['ada']);
    }

    public function daftar(string $idDosen): array
    {
        return $this->ambil(
            "SELECT iz.id_izin, iz.id_pertemuan, iz.nim_mahasiswa, iz.jenis, iz.keterangan, iz.status, iz.tgl_ajuan,
                    ps.nama_personal AS nama_mahasiswa, mk.nama_matkul, pk.tanggal_pertemuan
             FROM pengajuan_izin iz
             JOIN pertemuan_kuliah pk ON CAST(pk.id_pertemuan AS text) = CAST(iz.id_pertemuan AS text)
             JOIN pengampu p ON p.id_pengampu = pk.id_pengampu
             JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
             JOIN mahasiswa m ON m.nim_mahasiswa = iz.nim_mahasiswa
             JOIN personal ps ON ps.id_personal = m.id_personal
             WHERE p.id_dosen = ?
             ORDER BY (iz.status = 'menunggu') DESC, iz.tgl_ajuan DESC",
            [$idDosen]
        );
    }

    public function ubahStatus(string $idDosen, string $idIzin, string $status): bool
    {
        $st = $this->pdo->prepare(
            "UPDATE pengajuan_izin SET status = ?
             WHERE CAST(id_izin AS text) = ? AND status = 'menunggu'
               AND CAST(id_pertemuan AS text) IN (
                    SELECT CAST(pk.id_pertemuan AS text)
                    FROM pertemuan_kuliah pk JOIN pengampu p ON p.id_pengampu = pk.id_pengampu
                    WHERE p.id_dosen = ?)"
        );
        $st->execute([$status, $idIzin, $idDosen]);
        return $st->rowCount() > 0;
    }
}
