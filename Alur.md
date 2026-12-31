# Alur Sistem Presensi Biometrik Kampus

## Absensi Wajah

```mermaid
sequenceDiagram
    actor D as Dosen
    actor M as Mahasiswa
    participant S as Sistem

    D->>S: Membuka absensi (mata kuliah, ruangan, tanggal, jam)
    M->>S: Memilih kelas yang sedang dibuka
    M->>S: Memindai wajah
    S->>S: Mencocokkan dengan data wajah tersimpan
    alt Wajah dikenali dan terdaftar di kelas
        S-->>M: Kehadiran tercatat
    else Wajah dikenali tetapi bukan peserta
        S-->>M: Ditolak, bukan peserta kuliah
    else Wajah tidak dikenali
        S-->>M: Diminta mencoba lagi
    end
    D->>S: Menutup absensi
    D->>S: Melihat rekap
```

## Pengajuan Izin atau Sakit

```mermaid
stateDiagram-v2
    state "menunggu" as T
    state "disetujui" as Y
    state "ditolak" as N
    [*] --> T: Mahasiswa mengajukan
    T --> Y: Dosen menyetujui
    T --> N: Dosen menolak
```

## Akun

```mermaid
flowchart LR
    A[Akademik] --> B[Membuat akun mahasiswa atau dosen]
    B --> C[Akun aktif]
    C -->|Bekukan| D[Akun beku]
    D -->|Aktifkan| C
```
