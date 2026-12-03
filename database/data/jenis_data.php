<?php

/*
 * Daftar jenis data (klasifikasi dokumen) per seksi.
 * Sumber: docs/SATU DATA PERHUBUNGAN.pdf hal. 7–14.
 * Kunci = slug seksi (tabel units). Dipakai oleh migrasi dan DatabaseSeeder.
 * Setelah aplikasi berjalan, daftar ini dikelola Superadmin lewat menu Kelola > Jenis Data.
 */

return [
    'sub-umum-kepegawaian' => [
        'Struktur Organisasi',
        'Data ASN',
        'Data Kepegawaian',
        'LHKPN',
        'LHKASN',
        'Survei Kepuasan Masyarakat',
        'Daftar KIB',
        'SKP',
        'Surat Masuk',
        'Surat Keluar',
        'Agenda',
        'Surat Perintah Tugas',
        'SK Kepala Dinas',
        'SOP',
        'Standar Pelayanan',
        'Data Tambahan',
    ],

    'sub-perencanaan-keuangan' => [
        'Laporan Bulanan',
        'Perjanjian Kerja',
        'Renja',
        'DPA',
        'Renstra',
        'LKjIP',
        'Laporan Pengelolaan Resiko',
        'Laporan Keuangan',
        'Neraca',
        'Laporan Arus Kas',
        'RKPD',
        'Crosscutting',
        'Probis',
        'RKA',
        'SK',
        'LKPD',
        'LPPD',
        'IKU & IKK',
        'Pohon Kinerja',
        'Cascading',
        'Data Tambahan',
    ],

    'seksi-angkutan-terminal' => [
        'SOP',
        'Penerbitan Rekom',
        'Data Angkutan',
        'Data Terminal',
        'Kegiatan Seksi Angkutan dan Terminal',
        'Kegiatan Tahunan Seksi Angkutan dan Terminal',
        'Data Tambahan',
    ],

    'seksi-pengujian-kendaraan-bermotor' => [
        'Surat Masuk',
        'Surat Keluar',
        'Struktur Organisasi',
        'SOP',
        'SPT',
        'SPK / Surat Pesanan',
        'Laporan Pengeluaran Barang',
        'Laporan Jumlah Kendaraan Bermotor Wajib Uji',
        'Data Tambahan',
    ],

    'seksi-lalu-lintas' => [
        'Perlintasan Sebidang Kereta Api',
        'Rekom Penggunaan Jalan Selain Kepentingan Lalu Lintas',
        'Andalalin',
        'Rekapitulasi Hibah',
        'SOP',
        'SPT',
        'Data Tambahan',
    ],

    'seksi-perparkiran' => [
        'Titik Parkir Digital',
        'Data Jukir',
        'Data Korlap Parkir',
        'SOP',
        'SPT Jukir',
        'SPT Kegiatan',
        'Data Tambahan',
    ],

    'seksi-prasarana-jalan' => [
        'Data Inventarisasi PJU',
        'Meterisasi',
        'Pemeliharaan PJU',
        'Pengadaan & Pemasangan PJU',
        'SOP',
        'Surat Masuk',
        'Surat Keluar',
        'SPT',
        'Data Tambahan',
    ],

    'seksi-perlengkapan-jalan' => [
        'Data Inventarisasi Perlengkapan Jalan',
        'Pemeliharaan Perlengkapan Jalan',
        'Pengadaan & Pemasangan Perlengkapan Jalan',
        'SOP',
        'Surat Masuk',
        'Surat Keluar',
        'SPT',
        'Data Tambahan',
    ],
];
