# Cara Pasang & Pakai Inject Dokumen Dummy SIPADA

`documents:inject` mengisi SIPADA dengan **dokumen dummy** untuk uji coba atau demo: dokumen untuk semua seksi dan jenis data, lengkap dengan file PDF/PNG yang bisa dibuka dan dicetak, plus sebagian berupa link.

- **Bisa dijalankan berulang.** Setiap kali dijalankan, dokumen **ditambah**, tidak menimpa yang sudah ada.
- **Dokumen asli aman.** `documents:clear` hanya menghapus dokumen dummy.

---

## 1. File yang perlu dipasang

| File (path dari folder project) | Fungsi |
|---|---|
| `app\Console\Commands\InjectDocuments.php` | Perintah `php artisan documents:inject` (tambah dummy) |
| `app\Console\Commands\ClearDocuments.php` | Perintah `php artisan documents:clear` (hapus dummy saja) |
| `docs\CARA PASANG INJECT DUMMY.md` | Panduan ini |

Tidak perlu `composer install`, migrasi, atau library tambahan.

---

## 2. Cara pasang

**Lewat git** (kalau sudah di-push):

```powershell
cd D:\sipada\sipada2
git pull
php artisan optimize:clear
```

**Copy manual:** copy file-file di atas ke **path yang sama persis** di folder project client, timpa `ClearDocuments.php` yang lama, lalu jalankan `php artisan optimize:clear`.

**Cek pemasangan:**

```powershell
php artisan list documents
```

Di daftar harus muncul `documents:inject`, dan keterangan `documents:clear` harus berbunyi *"Hapus semua dokumen dummy ..."*.

> **Sebelum dipakai di komputer client yang sudah berisi data asli, backup dulu database MySQL dan folder `storage\app`.**

---

## 3. Cara pakai

Jalankan dari folder project, misalnya `D:\sipada\sipada2`.

| Tujuan | Perintah |
|---|---|
| Tambah 500 dokumen (default), tahun acak 2015–tahun ini | `php artisan documents:inject` |
| Tambah 1.000 dokumen | `php artisan documents:inject 1000` atau `php artisan documents:inject --total=1000` |
| 1.000 dokumen, hanya tahun 2018–2026 | `php artisan documents:inject --total=1000 --from=2018 --to=2026` |
| Sangat banyak, cepat (link saja, tanpa file) | `php artisan documents:inject --total=50000 --link` |
| Lihat jumlah dummy & asli | `php artisan documents:inject --info` |
| **Hapus semua dummy** (dokumen asli aman) | `php artisan documents:clear` |
| Tanpa pertanyaan konfirmasi | tambahkan `--force` |

Mau inject lagi? Jalankan perintah yang sama sekali lagi, dokumennya akan bertambah sebanyak `--total`.

**Aturan `--from` / `--to`:**
- Diisi **keduanya**: tahun dokumen diacak di antara keduanya, misalnya `--from=2018 --to=2026`.
- **Tidak diisi keduanya**: tahun diacak dari 2015 sampai tahun ini.
- Diisi **salah satu saja**, atau `--from` lebih besar dari `--to`: perintah berhenti dengan pesan error dan tidak ada data yang ditambah.

---

## 4. Isi dokumen dummy

- **Judul:** `{jenis data} {periode acak} {tahun}`, misalnya *Surat Keluar Bulan Juli 2018* atau *Data ASN 2024*. Jenis data diambil dari daftar jenis data **aktif** milik seksinya.
- **Tipe:** sekitar 25% link, 45% PDF, dan 30% salinan file dari `public\images`. Dengan `--link`, semuanya link.
  - **PDF** dibuat oleh perintah ini (PHP murni). Isinya judul, seksi, bidang, jenis data, tahun, dan tulisan "DOKUMEN DUMMY".
  - **Gambar** adalah salinan logo `dishub.png` / `pemkab.png`. Logo aslinya tidak diubah. File lain yang ditaruh di `public\images` (pdf, docx, xlsx, pptx, jpg, png, maks. 10 MB) otomatis ikut dipakai. **Jangan taruh file rahasia di sana**, karena isi `public` bisa dibuka lewat URL.
- **Pengunggah:** admin bidang yang bersangkutan, sebagian `dishub` (superadmin).
- **Penanda dummy:** nama file di storage diawali `DUMMY-`, dan link diawali `https://example.com/sipada-dummy/`. Upload asli tidak pernah memakai pola ini.
- **Ukuran disk:** setiap dokumen gambar ±190 KB, dan setiap PDF ±1 KB. Untuk puluhan ribu dokumen ke atas, pakai `--link`.

---

## 5. Perbedaan perintah `documents:*`

| Perintah | Dokumen dummy | Dokumen ASLI | File | Riwayat aktivitas |
|---|---|---|---|---|
| `documents:inject` | ditambah | aman | file dummy dibuat | tetap |
| `documents:clear` | **dihapus** | **aman** | hanya file `DUMMY-` dihapus | tetap |
| `documents:cleanup` | dihapus | ⚠️ **DIHAPUS** | ⚠️ **semua file dihapus** | ⚠️ dihapus |
| `documents:organize` | – | – | dipindah ke folder tahun/seksi yang benar | tetap |

> **Jangan jalankan `documents:cleanup` di client yang sudah berisi data asli.** Semua dokumen dan file asli akan hilang permanen. Untuk membuang dummy, cukup pakai `documents:clear`.
