<?php
class TutupAbsensi extends Model
{
    public function sesiBuka(string $idDosen): array
    {
        return $this->ambil(
            "SELECT pk.id_pertemuan, pk.tanggal_pertemuan, pk.jam_mulai, pk.jam_selesai,
                    pk.kode_ruangan, mk.nama_matkul,
                    (SELECT COUNT(*) FROM rekap_absensi r
                      WHERE r.id_pertemuan = pk.id_pertemuan AND LOWER(r.status_kehadiran) = 'hadir') AS jml_hadir
             FROM pengampu p
             JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
             JOIN pertemuan_kuliah pk ON pk.id_pengampu = p.id_pengampu
             WHERE p.id_dosen = ? AND pk.status = true
             ORDER BY pk.tanggal_pertemuan, pk.jam_mulai",
            [$idDosen]
        );
    }

    public function tutup(string $idDosen, string $idPertemuan): bool
    {
        $st = $this->pdo->prepare(
            "UPDATE pertemuan_kuliah SET status = false, tgl_update = NOW()
             WHERE CAST(id_pertemuan AS text) = ? AND status = true
               AND id_pengampu IN (SELECT id_pengampu FROM pengampu WHERE id_dosen = ?)"
        );
        $st->execute([$idPertemuan, $idDosen]);
        return $st->rowCount() > 0;
    }
}
