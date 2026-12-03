# Pertanyaan Pengembangan SIPADA

Pertanyaan berikut belum terjawab di dokumen *Satu Data Perhubungan* dan *Desain SIPADA*. Mohon dijawab sesuai urutan prioritas, karena jawabannya menentukan dasar pembuatan aplikasi.

Setiap pertanyaan sudah diberi **jawaban sementara**, yaitu cara kerja aplikasi SIPADA saat ini. Jika sudah sesuai, cukup tulis "sesuai". Jika belum, mohon tulis yang seharusnya di bagian **Jawaban final**.

---

## 1. Role dan hak akses

Role apa saja yang ada di SIPADA, dan apa saja akses masing-masing? Contohnya Admin, Operator, atau pimpinan yang hanya melihat data.

Untuk setiap role, mohon dijelaskan:

- Data bidang mana saja yang boleh **dilihat**?
- Ke bidang/seksi mana saja boleh **mengunggah** data?
- Bagaimana akses ke data sensitif, seperti **LHKPN, Data ASN, Data Kepegawaian, dan SKP**?

**Jawaban sementara:**

Saat ini ada 2 role:

| Role | Melihat & download | Mengunggah, mengedit, menghapus | Kelola akun, jenis data, riwayat |
|---|---|---|---|
| **Superadmin** | Semua bidang | Semua bidang | Bisa |
| **Admin Bidang** | Semua bidang | Hanya seksi di bidangnya sendiri | Tidak |

- Akun admin dibuat **per bidang**. Satu akun Admin Sekretariat mengelola Sub Umum & Kepegawaian sekaligus Sub Perencanaan & Keuangan.
- Saat ini ada 1 akun Superadmin dan 4 akun Admin Bidang: Sekretariat, AJT, MRLL, dan PPJ. Seksi PKB dikelola Admin AJT.
- **Data sensitif tidak dibatasi** (keputusan klien). Semua akun yang sudah login bisa melihat dan mengunduh semua dokumen, termasuk LHKPN, Data ASN, Data Kepegawaian, dan SKP.
- Tidak ada role pimpinan yang hanya melihat data.

**Jawaban final:**

---

## 2. Tugas admin

Kemungkinan besar SIPADA memiliki admin. Tugas admin apa saja?

- Apakah admin yang **membuat akun**, **mereset password**, dan **menonaktifkan akun**?
- Apakah admin juga bisa **menambah atau mengubah daftar jenis data** setiap seksi?

**Jawaban sementara:**

- Superadmin bisa **mengelola dokumen di semua bidang** (mengunggah, mengedit, menghapus).
- Superadmin bisa **menambah, mengubah, mereset password, menonaktifkan, dan menghapus akun** lewat menu Kelola > Akun.
- Superadmin bisa **menambah, mengubah nama, mengurutkan, dan menonaktifkan jenis data** per seksi lewat menu Kelola > Jenis Data. Daftar awalnya sesuai *Satu Data Perhubungan* hal. 7–14.
- Superadmin bisa melihat **riwayat aktivitas** upload, edit, dan hapus dokumen.

**Jawaban final:**

---

## 3. Edit dan hapus dokumen

Apakah dokumen yang sudah diunggah boleh **diedit** atau **dihapus**? Jika boleh, oleh siapa?

**Jawaban sementara:**

- Dokumen **bisa diedit dan dihapus** oleh **Superadmin** dan **Admin bidang pemilik dokumen**.
- **Edit** bisa mengubah semua isi: seksi, jenis data, judul, tipe (file/link), tahun, file, dan link.
- **Hapus** cukup dengan konfirmasi Ya/Tidak, tanpa persetujuan atasan. File dokumen ikut terhapus permanen dan tidak bisa dikembalikan, tetapi tercatat di riwayat aktivitas.

**Jawaban final:**

---

## 4. Jenis dan ukuran file

- File apa saja yang boleh diunggah? Hanya **PDF**, atau juga **Word, Excel, dan gambar**?
- Berapa **batas ukuran** file?

**Jawaban sementara:**

- File yang diterima: **PDF, Word (DOC/DOCX), Excel (XLS/XLSX), PowerPoint (PPT/PPTX), dan gambar (JPG/PNG)**.
- Ukuran maksimal **5 MB** per file. File yang lebih besar langsung ditolak di browser sebelum dikirim, dan dicek lagi di server.
- Selain file, dokumen juga bisa disimpan dalam bentuk **link (URL)**.
- PDF dan gambar bisa dilihat langsung di aplikasi. Word, Excel, dan PowerPoint harus diunduh terlebih dahulu.

**Jawaban final:**
