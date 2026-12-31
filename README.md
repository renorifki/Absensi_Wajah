# Sistem Presensi Biometrik Kampus

Aplikasi web absensi mahasiswa dengan **pengenalan wajah**, dibangun dengan **PHP Native (pola MVC sederhana)** dan **PostgreSQL**. Dosen membuka sesi absensi, mahasiswa memindai wajah, dan kehadiran tercatat otomatis.

## Fitur

- **Absensi wajah (tanpa login):** pilih kelas yang sedang dibuka, pindai wajah, kehadiran tercatat. Sesi bisa diisi mulai 15 menit sebelum jam mulai sampai jam selesai.
- **Mahasiswa:** melihat hasil absensi, mengajukan izin atau sakit, melihat profil.
- **Dosen:** membuka dan menutup absensi, melihat rekap, menyetujui atau menolak pengajuan izin.
- **Akademik:** membuat akun, membekukan dan mengaktifkan akun, mengelola jadwal kuliah, meninjau laporan absensi.

> **Status pengembangan:** pendaftaran wajah mahasiswa belum selesai di versi ini. Pemindaian hanya mengenali wajah yang datanya sudah tersimpan di database.

## Teknologi

- PHP 8 (PDO, ekstensi `pdo_pgsql` dan `mbstring`)
- PostgreSQL
- HTML, CSS, JavaScript
- [`@vladmandic/face-api`](https://github.com/vladmandic/face-api) 1.7.12 lewat CDN (perlu koneksi internet)
- Apache (XAMPP atau Laragon)

## Struktur Folder

```text
.
├── app/
│   ├── controller/   # Pengendali alur (akademik/, dosen/, mahasiswa/)
│   ├── model/        # Query PostgreSQL
│   └── view/         # Tampilan HTML
├── config/           # Koneksi database dan sesi
├── database/         # Skema database (schema.sql)
├── public/           # CSS, JavaScript, gambar
├── .env.example      # Contoh pengaturan
└── index.php         # Pintu masuk, menuju halaman beranda
```

## Instalasi Lokal

1. Clone proyek ke folder `htdocs` (XAMPP) atau `www` (Laragon).
2. Aktifkan `pdo_pgsql` dan `mbstring` di `php.ini`.
3. Salin `.env.example` menjadi `.env`, lalu isi password PostgreSQL.
4. Buat database, lalu jalankan skemanya:
   ```bash
   createdb -U postgres Absensi_Mahasiswa
   psql -U postgres -d Absensi_Mahasiswa -f database/schema.sql
   ```
5. Isi data awal: tabel `peran` harus berisi `mahasiswa`, `dosen`, dan `akademik`, dan minimal satu akun akademik (password disimpan dalam bentuk hash `password_hash()`).
6. Buka `http://localhost/NAMA-FOLDER/`.

Akses kamera hanya berjalan di `localhost` atau HTTPS.

## Login

| Peran | Isian |
|---|---|
| Mahasiswa | NIM dan password |
| Dosen | Email dan password |
| Akademik | Email dan password |

## Keamanan

- Password disimpan dalam bentuk hash, dan form dilindungi token CSRF.
- `.env` tidak ikut di-upload. Folder `config/`, `database/`, dan `app/model/` ditutup lewat `.htaccess` (berlaku di Apache).
- Data wajah adalah data biometrik. Jangan pernah mengunggah isi database asli ke repositori.

## Keterbatasan

- Belum ada deteksi keaslian wajah (*liveness*) yang kuat, sehingga sistem belum cocok dipakai tanpa pengawasan.
- Data pemindaian dikirim dari browser, dan halaman absensi terbuka tanpa login.

## Dokumentasi Tambahan

- [Alur.md](Alur.md): alur proses absensi dan pengajuan izin.
