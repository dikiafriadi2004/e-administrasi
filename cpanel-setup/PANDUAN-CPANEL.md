# Panduan Deploy ke cPanel (Shared Hosting)

## Sistem Administrasi Digital Ilmu Komunikasi — USK

Panduan ini untuk menginstall aplikasi di hosting cPanel tanpa SSH dan tanpa terminal.

---

## Persiapan Sebelum Mulai

**Yang Anda butuhkan:**
- File ZIP project (sudah termasuk folder `vendor/`) — **WAJIB ada vendor/**
- Akses cPanel hosting
- Database MySQL yang sudah dibuat di cPanel
- Subdomain yang sudah dibuat di cPanel

> ⚠️ **PENTING:** File ZIP yang diserahkan ke klien HARUS menyertakan folder `vendor/`. Folder `vendor/` berisi semua dependensi PHP yang diperlukan aplikasi. Tanpa `vendor/`, installer akan gagal karena hosting shared tidak bisa menjalankan `composer install`. Pastikan ZIP digenerate dengan `vendor/` sudah ada di dalamnya.

---

## Langkah 1 — Buat Database di cPanel

1. Login ke cPanel Anda
2. Cari menu **MySQL Databases**
3. Di bagian "Create New Database", ketik nama database (contoh: `username_eadmin`) lalu klik **Create Database**
4. Scroll ke bawah ke bagian "MySQL Users", buat user baru:
   - Username: `username_eadmin` (atau nama pilihan Anda)
   - Password: buat password yang kuat, **catat password ini**
5. Scroll ke "Add User To Database", pilih user dan database yang baru dibuat, klik **Add**
6. Centang **ALL PRIVILEGES**, klik **Make Changes**
7. **Catat:** nama database, username, dan password

---

## Langkah 2 — Buat Subdomain di cPanel

1. Di cPanel, cari menu **Subdomains**
2. Ketik nama subdomain (contoh: `akademik`)
3. Domain utama dipilih otomatis
4. Document Root otomatis menjadi `public_html/akademik` — **ubah menjadi `public_html`** jika ini subdomain utama, atau biarkan jika menggunakan subdomain terpisah
5. Klik **Create**
6. **Catat** URL lengkap subdomain Anda (contoh: `https://akademik.namadomain.com`)

---

## Langkah 3 — Upload Project

1. Di cPanel, buka **File Manager**
2. Navigasi ke folder **home** (biasanya `/home/username/`)
3. Klik **Upload** di toolbar atas
4. Upload file ZIP project
5. Setelah upload selesai, klik kanan file ZIP → **Extract**
6. Pastikan folder hasil extract bernama `e-administrasi`
7. Struktur folder seharusnya:
   ```
   /home/username/
   ├── public_html/
   └── e-administrasi/
       ├── app/
       ├── bootstrap/
       ├── config/
       ├── database/
       ├── public/
       ├── resources/
       ├── routes/
       ├── storage/
       ├── vendor/     ← HARUS ADA
       └── ...
   ```

---

## Langkah 4 — Setup File public_html

### Opsi A — Menggunakan adapter index.php (Direkomendasikan)

1. Di File Manager, buka folder `e-administrasi/cpanel-setup/`
2. Klik kanan file `public_html_index.php` → **Copy**
3. Navigasi ke folder `public_html/`
4. Paste file tersebut
5. Rename menjadi `index.php`
6. Buka file `index.php` yang baru, klik **Edit**
7. Pastikan path di baris `define('LARAVEL_PATH', ...)` sesuai:
   ```php
   define('LARAVEL_PATH', dirname(__DIR__).'/e-administrasi');
   ```
   Jika folder project Anda berbeda nama, sesuaikan.
8. Simpan file
9. Kembali ke folder `cpanel-setup/`, copy file `public_html_htaccess`
10. Paste ke `public_html/`, rename menjadi `.htaccess`

### Opsi B — Copy seluruh isi public/

1. Di File Manager, buka folder `e-administrasi/public/`
2. Select semua file → Copy
3. Paste ke folder `public_html/`
4. Edit file `index.php` di `public_html/`, ubah path require:
   ```php
   require __DIR__.'/../e-administrasi/vendor/autoload.php';
   // dst sesuaikan path
   ```

> **Catatan:** Opsi A lebih mudah dan tidak perlu edit banyak file.

---

## Langkah 5 — Siapkan File .env

1. Di File Manager, buka folder `e-administrasi/cpanel-setup/`
2. Klik kanan file `.env.cpanel` → **Copy**
3. Navigasi ke folder `e-administrasi/`
4. Paste file tersebut
5. Rename menjadi `.env`
6. Klik kanan `.env` → **Edit**
7. Isi bagian berikut:
   ```
   APP_URL=https://subdomain.namadomain.com    ← URL subdomain Anda
   
   DB_DATABASE=nama_database                   ← dari Langkah 1
   DB_USERNAME=username_database               ← dari Langkah 1
   DB_PASSWORD=password_database              ← dari Langkah 1
   ```
8. Simpan file

---

## Langkah 6 — Upload dan Jalankan Installer

1. Di File Manager, buka folder `e-administrasi/cpanel-setup/`
2. Klik kanan file `install.php` → **Copy**
3. Navigasi ke folder `e-administrasi/public/`
4. Paste file tersebut
5. Buka browser, akses: `https://subdomain.namadomain.com/install.php`
6. Ikuti langkah-langkah di installer:
   - **Step 1:** Cek semua requirement ✓
   - **Step 2:** Konfirmasi konfigurasi database (sudah terisi dari .env)
   - **Step 3:** Tunggu proses setup (migrasi database, dll)
   - **Step 4:** Buat akun Admin dan Kaprodi
   - **Step 5:** Selesai — klik hapus installer dan buka halaman login

---

## Langkah 7 — Set Permission Folder

Jika installer melaporkan error permission, lakukan:

1. Di File Manager, klik kanan folder `e-administrasi/storage/` → **Change Permissions**
2. Set ke **755** atau **775**
3. Centang **Recurse into subdirectories**
4. Klik **Change Permissions**
5. Ulangi untuk folder `e-administrasi/bootstrap/cache/`

---

## Langkah 8 — Login

1. Buka browser, akses: `https://subdomain.namadomain.com/login`
2. Login dengan akun admin yang dibuat di Step 4 installer
3. Lengkapi **Pengaturan Sistem** (nama prodi, nama kaprodi, dll) di menu Pengaturan

---

## Troubleshooting

### Error 500 Internal Server Error
- Pastikan file `.env` sudah ada di folder `e-administrasi/`
- Pastikan `APP_KEY` sudah terisi (installer akan mengisi otomatis)
- Periksa permission folder `storage/` dan `bootstrap/cache/` (harus 755)

### Halaman tidak ditemukan / 404
- Pastikan file `.htaccess` sudah ada di `public_html/`
- Pastikan mod_rewrite aktif di hosting (hubungi support hosting)

### Installer gagal di Step 3
- Pastikan folder `vendor/` ada di dalam `e-administrasi/`
- Pastikan koneksi database benar
- Pastikan user database punya privilege ALL pada database tersebut

### Database sudah ada tapi installer minta buat ulang
- Installer akan cek apakah aplikasi sudah terinstall
- Jika sudah ada data, akan muncul konfirmasi — pilih sesuai kebutuhan

### File install.php tidak bisa dihapus
- Hapus manual via File Manager cPanel
- Navigasi ke `e-administrasi/public/`
- Klik kanan `install.php` → Delete

---

## Pembaruan Aplikasi (Update)

Jika ada update fitur di masa mendatang:

1. Download ZIP versi terbaru (pastikan ada `vendor/`)
2. Upload dan extract ke folder sementara (misalnya `e-administrasi-new`)
3. **Backup dulu** folder `e-administrasi` yang lama
4. Copy isi folder baru ke `e-administrasi`, **JANGAN timpa file `.env`**
5. Jalankan migration baru melalui installer atau hubungi developer

---

## Kontak Support

Jika mengalami kesulitan, hubungi tim developer dengan menyertakan:
- Screenshot error yang muncul
- URL hosting Anda
- Langkah terakhir yang berhasil dilakukan
