# Catatan Perbaikan SIPADA

Hasil pengecekan fungsi aplikasi SIPADA terhadap dokumen *Satu Data Perhubungan* dan *Desain SIPADA*.

Status: ⬜ belum dikerjakan · ✅ sudah diperbaiki

**Semua poin sudah diperbaiki per 15 November 2026.** Pengujian otomatis ada di `tests/Feature/SipadaTest.php` (jalankan `php artisan test`).

> **Saat memindahkan aplikasi ke server lain:**
> - Jalankan `php artisan migrate` agar struktur database ikut diperbarui.
> - Folder `storage/app/private` **wajib ikut disalin**, karena semua file dokumen tersimpan di sana.
>   Struktur foldernya `documents/{tahun}/{seksi}/`, misalnya `documents/2026/seksi-perparkiran/`. File yang tidak tercatat di database ada di `documents/orphan/`.
>   Jika ada file di luar struktur ini, jalankan `php artisan documents:organize --dry-run` untuk melihat rencananya, lalu `php artisan documents:organize` untuk memindahkannya.
> - Ekstensi PHP **GD** harus aktif, karena dipakai untuk membuat gambar captcha.
>
> Backup database sebelum perbaikan: `storage/app/backup/sipada_db-sebelum-perbaikan-2026-11-15.sql`

---

## A. Belum sesuai dengan dokumen

### 1. ✅ Jenis data per seksi

**Masalah sebelumnya:** hanya ada 6 jenis data umum (Data ASN, Struktur Organisasi, SKM, KIB, SKP, Dokumen Lainnya) yang dipakai semua seksi.

**Sudah diperbaiki:** setiap seksi punya daftar jenis data sendiri sesuai *Satu Data Perhubungan* hal. 7–14.

| Seksi | Jumlah |
|---|---|
| Sub Umum & Kepegawaian | 16 |
| Sub Perencanaan & Keuangan | 21 |
| Seksi Angkutan & Terminal | 7 |
| Seksi Pengujian Kendaraan Bermotor | 9 |
| Seksi Lalu Lintas | 7 |
| Seksi Perparkiran | 7 |
| Seksi Prasarana Jalan | 9 |
| Seksi Perlengkapan Jalan | 8 |

- Halaman seksi hanya menampilkan jenis data milik seksi tersebut.
- Pilihan jenis data di form Add Data dan Edit mengikuti seksi yang dipilih.
- Dokumen lama dipindah ke jenis data bernama sama di seksinya. Jika tidak ada yang sama, dokumen masuk ke "Data Tambahan".

**File terkait:** `database/data/jenis_data.php` (daftar awal), `database/migrations/2026_11_15_000002_make_classifications_per_unit.php`, `app/Models/Classification.php`, `app/Http/Controllers/UnitController.php`, `app/Http/Controllers/DocumentController.php`, `resources/views/documents/_form.blade.php`

---

### 2. ✅ PKB masuk ke bidang AJT

**Masalah sebelumnya:** PKB menjadi bidang ke-5 dengan akun sendiri.

**Sudah diperbaiki:**
- Sekarang ada 4 bidang: Sekretariat, AJT, MRLL, PPJ.
- Seksi Pengujian Kendaraan Bermotor berada di bawah AJT, dan Admin AJT bisa mengelola dokumennya.
- Akun `admin.pkb` **dinonaktifkan**, tidak dihapus. Superadmin bisa menghapus atau memakainya ulang lewat menu Kelola > Akun.

**File terkait:** `app/Models/Unit.php`, `database/migrations/2026_11_15_000001_update_roles_and_merge_pkb_into_atj.php`, `database/seeders/DatabaseSeeder.php`

---

### 3. ✅ Dokumen bisa diakses tanpa login

**Masalah sebelumnya:** route `download`, `edit`, dan `update` bisa diakses tanpa login, dan file disimpan di folder publik.

**Sudah diperbaiki:** semua route dokumen wajib login, dan file disimpan di folder privat `storage/app/private/documents/`.

---

## B. Kekurangan kecil

### 4. ✅ Rentang tahun diperbaiki

**Sudah diperbaiki:** pilihan tahun dibedakan antara tempat **melihat** dokumen dan tempat **menginput** dokumen. Tahun terbaru selalu tampil paling atas.

| Tempat | Tahun yang tampil | Contoh (2026) |
|---|---|---|
| **Menu atas** (submenu tiap seksi) | Hanya tahun yang punya dokumen **di seksi itu**. Seksi yang belum punya dokumen: tahun ini saja | mis. 2019, 2022, 2026 |
| **Pemilih Tahun di dashboard, halaman bidang, seksi, dan jenis data** | Hanya tahun yang punya dokumen di tempat itu, ditambah tahun yang sedang dibuka | — |
| **Form Add Data/Edit** | Dari **2015** (atau tahun dokumen tertua jika lebih awal) sampai **tahun depan** | 2015–2027 |
| **Rentang diagram "Dokumen per Tahun"** | Default 10 tahun yang berakhir di **tahun ini**; tahun depan tetap bisa dipilih manual | 2017–2026 |

- Jika tahunnya **5 atau kurang**, pilihan tahun tampil sebagai **list ke bawah**. Jika **6 atau lebih**, tampil sebagai **grid** 3 kolom (12 tahun per halaman, tombol ‹ ›).
- Begitu ada dokumen baru di tahun mana pun (termasuk tahun lama atau tahun depan), tahun itu otomatis muncul di menu dan pemilih tahun.
- Tahun depan disediakan di form karena dokumen perencanaan (RKA, Renja, SK, kontrak) sering dibuat setahun sebelumnya.

**File terkait:** `app/Models/Document.php` (`unitYears`, `yearOptions`, `allYearOptions`, `trendRange`, `ARCHIVE_START`), `resources/views/layouts/app.blade.php`

---

### 5. ✅ Tombol Edit hanya untuk yang berhak

**Sudah diperbaiki:** tombol Edit dan Hapus hanya tampil untuk Superadmin dan Admin bidang pemilik dokumen, baik di halaman Lihat maupun di daftar dokumen.

---

### 6. ✅ Edit dokumen lengkap

**Sudah diperbaiki:** form Edit sama dengan form Add Data. Semua isi bisa diubah: seksi, jenis data, judul, tipe (File ↔ URL), tahun, file, dan link. File lama otomatis dihapus jika diganti atau jika dokumen diubah menjadi link.

**File terkait:** `resources/views/documents/_form.blade.php` (dipakai bersama oleh form tambah dan edit)

---

### 7. ✅ Captcha berupa gambar

**Sudah diperbaiki:** captcha tampil sebagai gambar, dengan huruf miring, posisi acak, dan garis serta titik pengganggu. Setiap kode hanya bisa dipakai sekali.

**File terkait:** `app/Http/Controllers/AuthController.php`, `resources/views/auth/login.blade.php`

---

## C. Fitur yang ada di dokumen tapi belum ada di project

### 8. ✅ Tombol Print

**Sudah diperbaiki:** tombol **Print** tersedia di halaman Lihat untuk PDF dan gambar. Untuk Word, Excel, PowerPoint, dan link, tombol Print tidak muncul dan diganti petunjuk agar diunduh atau dibuka di tab baru terlebih dahulu.

---

## D. Role dan hak akses

### 9. ✅ Role: Superadmin dan Admin Bidang

| Role | Lihat & download | Upload, edit, hapus | Kelola akun, jenis data, riwayat |
|---|---|---|---|
| **Superadmin** | Semua bidang | Semua bidang | Bisa |
| **Admin Bidang** (1 akun per bidang) | Semua bidang | Hanya bidangnya sendiri | Tidak |

- Nilai `role` di database: `superadmin` dan `admin`.
- **Semua akun bisa melihat dan mengunduh dokumen semua bidang**, termasuk data pribadi seperti LHKPN, Data ASN, dan SKP. Fitur pembatasan data sensitif sempat dibuat, tetapi **tidak disetujui klien** sehingga dihapus.
- Role pimpinan yang hanya bisa melihat data **tidak dibuat**, sesuai keputusan.

---

## E. Usulan tambahan (tidak ada di dokumen)

### 10. ✅ Ganti password sendiri

Klik nama pengguna di pojok kanan atas, lalu pilih **Ganti Password**. Pengguna mengisi password lama, password baru (minimal 8 karakter), dan konfirmasi password baru.

**Tidak wajib ganti password:** akun baru, akun bawaan (`password123`), dan password yang direset Superadmin langsung bisa dipakai tanpa dipaksa mengganti password. Pengguna tetap bisa mengganti password sendiri kapan saja lewat menu Ganti Password.

### 11. ✅ Kelola akun (Superadmin)

Buka menu **Kelola > Akun**. Superadmin bisa menambah akun, mengubah nama, username, role, atau bidang, mereset password, mengaktifkan atau menonaktifkan akun, dan **menghapus akun**.
- **Nonaktifkan:** akun diblokir sementara dan bisa diaktifkan lagi. Akun yang dinonaktifkan langsung dikeluarkan walaupun sedang login.
- **Hapus:** akun dihapus permanen. Dokumen yang pernah diupload akun itu **tetap ada**, dan pengunggahnya tampil sebagai "akun terhapus".
- Superadmin tidak bisa menonaktifkan, menghapus, atau menurunkan role akunnya sendiri.

### 12. ✅ Kelola jenis data (Superadmin)

Buka menu **Kelola > Jenis Data**, lalu pilih seksi. Superadmin bisa menambah, mengubah nama, mengatur urutan, dan menonaktifkan jenis data. Jenis data yang nonaktif tidak muncul saat upload, tetapi dokumennya tetap bisa dibuka. Jenis data hanya bisa dihapus jika belum punya dokumen.

### 13. ✅ Riwayat aktivitas

- Halaman Lihat dokumen dan Dashboard menampilkan **nama pengunggah** dan tanggalnya.
- Buka menu **Kelola > Riwayat Aktivitas** (Superadmin) untuk melihat semua aktivitas upload, edit, dan hapus: siapa, kapan, dan dokumen apa. Riwayat bisa difilter per aksi dan dicari. Untuk edit, tercatat juga bagian apa saja yang diubah.
- Riwayat mulai tercatat sejak 15 November 2026. Aktivitas sebelum tanggal itu tidak ada di riwayat.

### 14. ✅ Diagram dokumen per tahun

- Dashboard menampilkan diagram batang **"Dokumen per Tahun"**, ditumpuk per bidang. Halaman bidang menampilkan diagram yang sama, ditumpuk per seksi.
- Rentang default 10 tahun yang berakhir di tahun ini (mis. 2017–2026), dan bisa diubah lewat pilihan **Dari – s/d**. Tahun yang kosong tetap tampil.
- Klik batang tahun mana pun untuk membuka tahun tersebut.
- Warna bidang: **Sekretariat** indigo, **AJT** biru, **MRLL** amber, **PPJ** hijau laut. Warna yang sama dipakai di badge role, dan sudah dicek tetap bisa dibedakan oleh pengguna buta warna.
- Tetap cepat walaupun dokumennya jutaan, karena rekap jumlah dokumen disimpan (cache) per tahun. Saat ada upload, edit, atau hapus, hanya tahun yang berubah yang dihitung ulang. Uji coba dengan 13 juta dokumen: dashboard terbuka dalam 0,07 detik.

**File terkait:** `app/Models/Document.php` (`yearlyTrend`, `unitCountsForYear`), `resources/views/partials/year-trend.blade.php`

### 15. ✅ Contoh dokumen (seed data)

- Tersedia 15–20 contoh dokumen untuk **setiap tahun 2017–2026** (total sekitar 184), tersebar di semua seksi dan jenis data.
- Setiap contoh punya **file asli** (PDF, Word, Excel, atau gambar hasil scan) berukuran kecil (di bawah 6 KB), berisi kop dinas, judul, isi, tabel, dan tanda tangan. Nama dan NIP di dalamnya fiktif.
- Pengunggahnya admin bidang masing-masing, dan tercatat di Riwayat Aktivitas.
- Cara menjalankan: `php artisan db:seed --class=DocumentSeeder`. Aman dijalankan berulang kali karena dokumen yang sudah ada dilewati. Pada instalasi baru, `php artisan migrate --seed` sudah termasuk contoh dokumen.

**File terkait:** `database/seeders/DocumentSeeder.php`, `database/seeders/Support/SampleFiles.php`

### 16. ✅ Halaman Data Terbaru

- Panel **Data Terbaru** di Dashboard dan halaman Bidang menampilkan 6 dokumen terakhir, dengan tombol **Lihat lebih banyak**.
- Tombol itu membuka halaman **Data Terbaru**, yang berisi semua dokumen urut dari yang terakhir diupload. Jika dibuka dari halaman bidang, filter bidangnya ikut terpasang.
- Model daftarnya sama dengan Riwayat Aktivitas: pilihan **10/25/50/100**, data dimuat otomatis saat di-scroll, ada keterangan "Menampilkan X dari Y", filter bidang, dan pencarian judul.
- **Pencarian langsung** tanpa tombol Cari: hasil dimuat **0,5 detik setelah berhenti mengetik** (debounce), tanpa reload halaman. Enter untuk langsung mencari. Model yang sama dipakai di halaman Riwayat Aktivitas.
- **Filter**: Bidang, Tipe, Tahun (hanya tahun yang ada datanya), dan Pengunggah. Filter bisa digabung dengan pencarian judul, dan ada tombol **Reset filter**. Daftar pilihannya tampil maksimal 5 baris, sisanya di-scroll.
- **Tipe dokumen**: PDF, Word (doc/docx), Excel (xls/xlsx), PowerPoint (ppt/pptx), Image (jpg/jpeg/png), dan Link, yaitu semua tipe yang boleh diupload. Tipe tiap dokumen juga tertulis di daftar.

**File terkait:** `app/Http/Controllers/DashboardController.php` (`recent`), `resources/views/documents/recent.blade.php`, `resources/views/partials/infinite-scroll.blade.php`
