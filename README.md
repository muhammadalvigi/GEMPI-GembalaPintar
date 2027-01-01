# GEMPI — Gembala Pintar

Sistem e-learning untuk **SD Gembala Baik 1 Pontianak**, dibangun dengan Laravel 12 dan Blade.

GEMPI membantu sekolah mengelola kegiatan belajar-mengajar secara digital melalui tiga portal terpisah: **admin**, **guru**, dan **orang tua**.

## Fitur

### Portal Admin
- Dashboard dan pencarian data
- Data guru dan data siswa (tambah, ubah, hapus, cetak)
- Manajemen kelas, jadwal pelajaran, dan mata pelajaran
- Tahun akademik dan pengumuman
- Absensi per jadwal beserta cetak rekap
- Materi dan tugas per jadwal
- Input, penguncian, dan cetak nilai rapor
- Pengaturan aplikasi dan backup database

### Portal Guru
- Dashboard dan pengaturan akun
- Data siswa beserta export ke Excel
- Jadwal mengajar dan absensi
- Kelola materi dan tugas untuk beberapa jadwal sekaligus
- Pemeriksaan dan penilaian pengumpulan tugas siswa, tersinkron ke buku nilai

### Portal Orang Tua
- Portal khusus orang tua untuk memantau kegiatan belajar anak

### Fitur Umum
- Halaman beranda dan kalender akademik
- Login terpisah untuk admin, guru, dan orang tua
- Lupa sandi melalui email

## Teknologi

- PHP 8.2+
- Laravel 12
- Blade (template engine)
- Maatwebsite Excel (export data)
- MySQL / MariaDB

## Cara Menjalankan

```bash
git clone https://github.com/muhammadalvigi/GEMPI-GembalaPintar.git
cd GEMPI-GembalaPintar
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database pada file `.env`, lalu jalankan migrasi dan server lokal:

```bash
php artisan migrate
php artisan serve
```

Aplikasi dapat diakses melalui `http://127.0.0.1:8000`.

> Jangan pernah meng-commit file `.env` ke repository — file tersebut berisi kredensial database dan kunci aplikasi.

## Struktur Proyek

```
app/Http/Controllers/   Controller admin, guru, orang tua, dan autentikasi
app/Models/             Model data (kelas, jadwal, materi, tugas, nilai, dll.)
database/migrations/    Skema tabel database
resources/views/        Tampilan Blade untuk admin, guru, orang tua, dan auth
routes/web.php          Definisi rute aplikasi
```

## Pengembang

Dikembangkan oleh [Muhammad Alvigi](https://github.com/muhammadalvigi).
