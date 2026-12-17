# SIPADA

**Sistem Informasi Pengelolaan Data – Dinas Perhubungan Kabupaten Tegal**

Aplikasi web untuk mengarsipkan dan mengelola dokumen per bidang, seksi, jenis data, dan tahun. Dibangun dengan Laravel 12.

---

## Spesifikasi yang Dibutuhkan

### 1. PHP
- **PHP 8.2 atau lebih baru** (dikembangkan dengan PHP 8.4)
- Ekstensi PHP yang harus aktif:
  `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `curl`, `dom`, `filter`, `hash`, `session`, `pcre`
- Pengaturan `php.ini` (aplikasi menerima upload dokumen sampai 10 MB):

  ```ini
  upload_max_filesize = 10M
  post_max_size = 12M
  ```

### 2. Database
- **MySQL 8.0** (dikembangkan dengan MySQL 8.0.30)

### 3. Web Server
- **Apache 2.4** (dengan `mod_rewrite`) atau **Nginx**
- Dikembangkan dengan Apache 2.4.54
- Document root diarahkan ke folder **`public`**

### 4. Composer 2
- Untuk memasang library Laravel 12 (v12.69.3)

> Node.js **tidak diperlukan** untuk menjalankan aplikasi. CSS aplikasi sudah jadi di `public/css/sipada.css`.

---

## Instalasi

### 1. Ambil source code

```bash
git clone https://github.com/belvalinagita-bit/sipada.git
cd sipada
```

### 2. Pasang library

```bash
composer install
```

Untuk server produksi:

```bash
composer install --no-dev --optimize-autoloader
```

### 3. Buat file konfigurasi `.env`

```bash
cp .env.example .env
php artisan key:generate
```

> Di Windows (PowerShell) ganti `cp` dengan `copy`.

Buka `.env`, lalu sesuaikan bagian database dan aplikasi. Di `.env.example` baris `DB_HOST` sampai `DB_PASSWORD` masih diawali `#`, jadi **hapus tanda `#`-nya** dan ganti `DB_CONNECTION=sqlite` menjadi `mysql`:

```env
APP_NAME=SIPADA
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sipada_db
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Buat database dan isi data awal

Buat dulu database kosong `sipada_db` di MySQL, misalnya lewat phpMyAdmin atau HeidiSQL:

```sql
CREATE DATABASE sipada_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lalu buat tabel dan data awalnya (seksi, jenis data, dan akun):

```bash
php artisan migrate --seed
```

### 5. Jalankan

**Untuk uji coba di satu komputer:**

```bash
php artisan serve
```

Buka http://localhost:8000.

**Untuk dipakai banyak pengguna:** gunakan Apache atau Nginx dengan document root ke folder `public`. Lihat [Deploy ke Server](#deploy-ke-server).

---

## Akun Awal

Semua akun awal memakai password **`password123`**. Login menggunakan **username**, bukan email.

| Username | Role | Akses |
|---|---|---|
| `dishub` | Superadmin | Semua bidang + menu Kelola |
| `admin.sekretariat` | Admin | Bidang Sekretariat |
| `admin.ajt` | Admin | Bidang AJT |
| `admin.mrll` | Admin | Bidang MRLL |
| `admin.ppj` | Admin | Bidang PPJ |

> **Ganti semua password** lewat menu **Ganti Password** setelah aplikasi dipasang.

---

## Deploy ke Server

### 1. Pengaturan `.env` untuk produksi

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://alamat-domain-aplikasi
```

> `APP_DEBUG` **wajib `false`**. Kalau `true`, halaman error akan menampilkan detail teknis, termasuk konfigurasi database.

### 2. Optimasi

```bash
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Setiap kali `.env` atau kode diubah, jalankan `php artisan optimize:clear`, lalu ulangi perintah optimasi di atas.

### 3. Hak akses folder (server Linux)

Folder `storage` dan `bootstrap/cache` harus bisa ditulis oleh web server:

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

### 4. Konfigurasi web server

**Apache:** arahkan `DocumentRoot` ke folder `public`, lalu aktifkan `mod_rewrite` dan `AllowOverride All`. File `public/.htaccess` sudah tersedia.

**Nginx:** contoh konfigurasi minimal:

```nginx
server {
    listen 80;
    server_name alamat-domain-aplikasi;
    root /var/www/sipada/public;
    index index.php;

    client_max_body_size 12M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

> Sesuaikan `server_name`, `root`, dan versi `php-fpm` dengan server.

---

## Lokasi File Dokumen

File dokumen yang diupload disimpan di `storage/app/private/documents/{tahun}/{seksi}/` dan **hanya bisa dibuka setelah login**.

**Backup rutin** dua hal ini:
1. Database MySQL `sipada_db`
2. Folder `storage/app`

---

## Perintah Artisan Tambahan

| Perintah | Fungsi |
|---|---|
| `php artisan documents:rapikan --dry-run` | Cek file dokumen yang salah folder (tanpa memindahkan) |
| `php artisan documents:rapikan` | Pindahkan file dokumen ke folder tahun/seksi yang benar |
| `php artisan documents:inject 1000` | Tambah 1000 dokumen **dummy** untuk uji coba |
| `php artisan documents:inject 1000 --from=2018 --to=2026` | Dokumen dummy hanya untuk tahun 2018–2026 |
| `php artisan documents:inject --info` | Lihat jumlah dokumen dummy dan asli |
| `php artisan documents:clear` | Hapus **semua dokumen dummy** (dokumen asli aman) |
| `php artisan documents:cleanup` | ⚠️ Hapus **SEMUA** dokumen, file, dan riwayat (termasuk yang asli) |

Panduan dokumen dummy: [docs/CARA PASANG INJECT DUMMY.md](docs/CARA%20PASANG%20INJECT%20DUMMY.md)

---

## Pengujian

```bash
php artisan test
```

Pengujian memakai database SQLite di memori, jadi ekstensi `pdo_sqlite` harus aktif. Database MySQL tidak tersentuh.
