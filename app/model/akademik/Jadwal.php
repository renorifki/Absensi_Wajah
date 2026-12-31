<?php
class Jadwal extends Model
{
    public function cari(int $idJadwal): ?array
    {
        return $this->satu('SELECT * FROM jadwal_kuliah WHERE id_jadwal = ?', [$idJadwal]);
    }

    public function daftar(): array
    {
        return $this->semua(
            "SELECT j.*, mk.nama_matkul, pd.nama_personal AS nama_dosen
             FROM jadwal_kuliah j
             JOIN pengampu p ON p.id_pengampu = j.id_pengampu
             JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
             LEFT JOIN dosen d ON d.id_dosen = p.id_dosen
             LEFT JOIN personal pd ON pd.id_personal = d.id_personal
             ORDER BY array_position(ARRAY['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'], j.hari::text), j.jam_mulai"
        );
    }

    public function daftarPengampu(): array
    {
        return $this->semua(
            "SELECT p.id_pengampu, mk.nama_matkul, pd.nama_personal AS nama_dosen
             FROM pengampu p
             JOIN mata_kuliah mk ON mk.id_matkul = p.id_matkul
             LEFT JOIN dosen d ON d.id_dosen = p.id_dosen
             LEFT JOIN personal pd ON pd.id_personal = d.id_personal
             ORDER BY mk.nama_matkul, pd.nama_personal"
        );
    }

    public function pengampuAda(string $idPengampu): bool
    {
        return $this->ada('SELECT 1 FROM pengampu WHERE id_pengampu::text = ?', [$idPengampu]);
    }

    public function bentrok(array $isian): bool
    {
        return $this->ada(
            "SELECT 1 FROM jadwal_kuliah j
             JOIN pengampu p ON p.id_pengampu = j.id_pengampu
             WHERE j.hari = ? AND j.jam_mulai < ? AND j.jam_selesai > ? AND j.id_jadwal <> ?
               AND (LOWER(j.ruang) = LOWER(?) OR LOWER(j.kelas) = LOWER(?)
                    OR p.id_dosen = (SELECT id_dosen FROM pengampu WHERE id_pengampu::text = ?))
             LIMIT 1",
            [$isian['hari'], $isian['jam_selesai'], $isian['jam_mulai'], $isian['id_jadwal'],
             $isian['ruang'], $isian['kelas'], $isian['id_pengampu']]
        );
    }

    public function tambah(array $isian): void
    {
        $this->pdo->prepare(
            'INSERT INTO jadwal_kuliah (id_pengampu, hari, jam_mulai, jam_selesai, ruang, kelas)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$isian['id_pengampu'], $isian['hari'], $isian['jam_mulai'],
                    $isian['jam_selesai'], $isian['ruang'], $isian['kelas']]);
    }

    public function ubah(array $isian): bool
    {
        $q = $this->pdo->prepare(
            'UPDATE jadwal_kuliah SET id_pengampu = ?, hari = ?, jam_mulai = ?, jam_selesai = ?, ruang = ?, kelas = ?
             WHERE id_jadwal = ?'
        );
        $q->execute([$isian['id_pengampu'], $isian['hari'], $isian['jam_mulai'],
                     $isian['jam_selesai'], $isian['ruang'], $isian['kelas'], $isian['id_jadwal']]);
        return $q->rowCount() === 1;
    }

    public function hapus(int $idJadwal): bool
    {
        $q = $this->pdo->prepare('DELETE FROM jadwal_kuliah WHERE id_jadwal = ?');
        $q->execute([$idJadwal]);
        return $q->rowCount() === 1;
    }
}
