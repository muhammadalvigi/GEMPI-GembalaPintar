# Deploy GEMPI ke Railway (gratis)

Panduan ini membuat GEMPI online di Railway dengan database SQLite dan
upload file yang persisten di satu Volume. Konfigurasi deploy sudah ada di
repo (`Dockerfile`, `docker/start.sh`, `railway.toml`), jadi langkah manualnya
tinggal di dashboard Railway.

> Data lokal tidak ikut pindah. Database online mulai kosong (hasil migration
> + seed admin), data siswa/guru di laptop tidak terbawa. Jangan pakai data
> siswa asli sebelum password admin diganti dari bawaan dan ada backup.

## 1. Buat akun & proyek

1. Daftar di https://railway.app (bisa pakai akun GitHub).
2. **New Project** → **Deploy from GitHub repo** → pilih repo
   `GEMPI-GembalaPintar`. Izinkan Railway mengakses repo itu bila diminta.
3. Railway akan mulai build dari `Dockerfile`. Biarkan saja dulu; deploy
   pertama mungkin gagal/restart sebelum Volume dan Variables beres, itu wajar.

## 2. Tambah Volume (WAJIB, agar data tidak hilang)

1. Klik service GEMPI → tab **Settings** (atau klik kanan service) →
   **Volumes** → **Add Volume**.
2. Mount path isi persis: `/data`
3. Simpan. Satu volume ini menampung database SQLite
   (`/data/database.sqlite`), upload publik (`/data/storage`), dan
   APP_KEY hasil generate.

Tanpa volume, database dan upload hilang setiap redeploy.

## 3. Isi Variables

Klik service GEMPI → tab **Variables** → **Raw Editor**, tempel ini lalu
ganti dua nilai rahasia:

```env
APP_NAME=GEMPI
APP_ENV=production
APP_DEBUG=false
APP_URL=https://GANTI-SETELAH-GENERATE-DOMAIN.up.railway.app
APP_KEY=
DB_CONNECTION=sqlite
DB_DATABASE=/data/database.sqlite
PUBLIC_STORAGE_PATH=/data/storage
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
LOG_CHANNEL=stderr
SEED_ADMIN_PASSWORD=GANTI-DENGAN-PASSWORD-ADMIN-YANG-KUAT
```

Catatan:

- `APP_KEY` boleh dikosongkan: saat start pertama, aplikasi men-generate
  APP_KEY dan menyimpannya di volume (`/data/.app_key`), jadi sesi tidak
  invalid tiap redeploy. Kalau mau isi manual, generate di lokal dengan
  `php artisan key:generate --show` lalu tempel hasilnya. Jangan pernah
  commit APP_KEY ke GitHub.
- `SEED_ADMIN_PASSWORD` dipakai sekali untuk membuat akun admin
  (username `admin`) dan tahun ajaran aktif. Setelah berhasil login,
  hapus variabel ini dari Railway dan ganti password admin dari aplikasi.
- `APP_URL` diisi setelah domain dibuat (langkah 4), lalu redeploy.

## 4. Generate domain

1. Service GEMPI → **Settings** → **Networking** → **Generate Domain**.
   Port yang dipakai aplikasi adalah `$PORT` dari Railway (default 8080).
2. Salin domainnya (mis. `https://gempi-xxxx.up.railway.app`), isi ke
   variabel `APP_URL`, lalu **Redeploy**.

## 5. Cek hasil

1. Buka domainnya: halaman beranda GEMPI harus tampil.
2. Login admin dengan username `admin` dan password dari
   `SEED_ADMIN_PASSWORD`.
3. Langsung ganti password admin, lalu hapus `SEED_ADMIN_PASSWORD`
   dari Variables.
4. Uji upload materi/foto, lalu redeploy sekali dan pastikan file serta
   data masih ada (tanda volume bekerja).

## Update berikutnya

Setiap push ke branch `main` di GitHub otomatis memicu redeploy di Railway.
Start script menjalankan `php artisan migrate --force` setiap deploy, jadi
migration baru ikut jalan. Database dan upload di volume tidak tersentuh.

## Catatan tier gratis

- Plan Free memberi kredit pemakaian $5/bulan; aplikasi bisa tidur saat
  idle, jadi akses pertama setelah lama tidak dibuka terasa lambat.
- Kalau kredit habis, service berhenti sampai bulan berikutnya atau upgrade.
- Backup berkala tetap perlu: unduh file database dari volume / ekspor data
  dari menu backup admin sebelum perubahan besar.
