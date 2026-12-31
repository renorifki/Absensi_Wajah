<?php
class Dashboard extends Model
{
    public function ringkasan(): array
    {
        $tabel = [
            'Mahasiswa'   => 'mahasiswa',
            'Dosen'       => 'dosen',
            'Mata Kuliah' => 'mata_kuliah',
            'Pertemuan'   => 'pertemuan_kuliah',
        ];
        $hasil = [];
        foreach ($tabel as $label => $nama) {
            $hasil[$label] = (int)$this->pdo->query("SELECT COUNT(*) FROM $nama")->fetchColumn();
        }
        return $hasil;
    }
}
