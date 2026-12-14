<!-- Header Logo MR. COFFEE -->
<p align="center">
  <img src="assets/logo-MR.svg" alt="Logo MR. COFFEE" width="130">
</p>

<!-- Banner Animasi Utama (SVG) -->
<p align="center">
  <img src="assets/banner-svg.svg" alt="Banner Sistem Pengelolaan Pesanan" width="100%">
</p>

<h1 align="center">☕ Sistem Pengelolaan Pesanan pada UMKM Warung Kopi</h1>

<p align="center">
  <b>Mata Kuliah:</b> Manajemen Proyek Perangkat Lunak (MPPL) &nbsp;|&nbsp; 
  <b>Kelompok:</b> 8 &nbsp;|&nbsp; 
  <b>Tahun:</b> 2026
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP Badge">
  <img src="https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel Badge">
  <img src="https://img.shields.io/badge/SQLite-003B57?style=for-the-badge&logo=sqlite&logoColor=white" alt="SQLite Badge">
  <img src="https://img.shields.io/badge/TailwindCSS-38BDF8?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="TailwindCSS Badge">
</p>

---

Aplikasi kasir untuk warung kopi. Kasir mencatat pesanan lewat pemilih menu bergambar, memantau status pesanan, dan menerima pembayaran tunai. Admin pemilik memegang laporan penjualan dan penghapusan menu.

## Akun demo

Seeder membuat dua akun demo dan tidak menimpa akun yang sudah ada. Nilainya dapat diganti lewat `.env` (`MR_COFFEE_DEMO_*`).

| Peran | Username | Kata sandi | Akses |
| :--- | :--- | :--- | :--- |
| Admin (pemilik) | `admin` | `admin123` | Semua halaman: tambah, ubah, dan hapus menu, serta Laporan penjualan dengan ekspor CSV |
| Kasir | `kasir` | `kasir123` | Dashboard, Buat pesanan, Daftar pesanan, Pembayaran, Riwayat transaksi, dan menandai menu habis atau tersedia di Kelola menu. Kasir tidak bisa menambah, mengubah, atau menghapus menu, dan tidak bisa membuka Laporan penjualan. |

Halaman login menampilkan dua kartu demo yang mengisi username dan kata sandi sekali klik.

---

## Fitur yang sudah berjalan

- **Login dan peran.** Setiap halaman memeriksa sesi dan peran. Akun yang dinonaktifkan langsung dikeluarkan. Menu navigasi hanya menampilkan halaman yang boleh dibuka peran tersebut.
- **Dashboard.** Empat angka ringkas (pendapatan hari ini, pesanan hari ini, pesanan aktif, menu tersedia) dan daftar pesanan terbaru. Setiap pesanan bisa diklik menuju Daftar pesanan, dan barisnya langsung disorot.
- **Kelola menu bergambar (admin).** Menu punya nama, kategori, harga, status tersedia/habis, dan gambar. Daftar menu tampil sebagai grid kartu. Tombol "Tambah menu baru" membuka modal, begitu juga tombol Ubah. Gambar diunggah ke public disk dengan pratinjau sebelum disimpan; gambar upload lama dihapus saat diganti, dan file upload ikut dihapus saat menu dihapus. Sepuluh menu bawaan sudah punya gambar di `public/images/menu/` yang ikut ter-commit; file bawaan itu tidak dihapus saat gambar diganti atau menu dihapus. Menu tanpa gambar memakai placeholder. Kasir hanya melihat daftar dan tombol "Tandai habis" atau "Tandai tersedia".
- **Buat pesanan.** Pemilih menu berupa grid kartu bergambar. Klik kartu untuk menambah item, jumlah bisa dinaikkan atau diturunkan, item bisa dihapus, dan total dihitung otomatis. Jenis pesanan makan di tempat atau bawa pulang; nomor meja wajib untuk makan di tempat. Meja yang sedang dipakai pesanan aktif bertanda "Terisi" dan tidak bisa dipilih, dan server ikut menolak pesanan baru ke meja itu. Catatan opsional. Harga selalu diambil dari daftar menu di server.
- **Daftar pesanan.** Daftar diperbarui tiap 15 detik. Status berjalan Menunggu, Diproses, Selesai, atau Dibatalkan. Pesanan yang belum lunas tetap punya tombol Bayar walaupun prosesnya sudah selesai. Tombol Batalkan hanya muncul selama pesanan belum selesai.
- **Pembayaran tunai.** Kasir memilih pesanan yang belum lunas, memasukkan uang diterima, dan kembalian dihitung otomatis. Setelah tercatat, struk tampil seperti kertas thermal 80mm dan bisa dicetak lewat dialog cetak peramban; yang tercetak hanya struknya.
- **Riwayat transaksi.** Daftar transaksi lunas dengan saringan tanggal.
- **Laporan penjualan (admin).** Total pendapatan dan jumlah transaksi per tanggal, daftar menu terlaris, dan tombol Ekspor CSV untuk transaksi lunas pada tanggal yang dipilih.

---

## Alur Sistem (Workflow)

1. Kasir masuk lewat halaman login. Sistem memeriksa username, kata sandi, dan status akun.
2. Dashboard menampilkan ringkasan hari ini dan pesanan terbaru.
3. Kasir membuka **Buat pesanan**, memilih menu bergambar, mengatur jumlah, memilih jenis pesanan dan nomor meja, lalu menyimpan. Server menghitung ulang total dari harga menu dan menyimpan pesanan dengan nomor `ORD-YYYYMMDD-NNN`.
4. Pesanan muncul di **Daftar pesanan** dengan status Menunggu. Kasir menekan Proses, lalu Selesai setelah pesanan disiapkan.
5. Kasir membuka **Pembayaran**, memilih pesanan yang belum lunas, memasukkan uang tunai, dan menyimpan. Status pembayaran berubah menjadi Lunas dan struk dapat dicetak.
6. Transaksi lunas masuk ke **Riwayat transaksi**. Admin dapat melihat **Laporan penjualan** per tanggal dan mengekspornya ke CSV.
7. Admin menambahkan atau mengubah menu lewat **Kelola menu**. Kasir hanya menandai menu habis atau tersedia lagi. Menu yang ditandai habis tidak muncul di pemilih menu pesanan.
8. Meja otomatis terisi saat ada pesanan makan di tempat yang belum lunas, dan otomatis bebas lagi setelah pesanannya lunas atau dibatalkan. Tidak ada tombol bebas meja.

---

## 📋 Manajemen Proyek

Pantau backlog, sprint, dan tugas tim melalui **[Jira Board — Proyek MSP](https://kurniawaniqbal241.atlassian.net/jira/software/projects/MSP/boards/2)**. Akses memerlukan akun yang memiliki izin pada proyek Jira.

---

## 📌 Latar Belakang & Permasalahan

Warung kopi merupakan salah satu jenis UMKM yang memiliki aktivitas transaksi cukup tinggi, terutama pada saat jam ramai. Dalam prosesnya, pelanggan menyampaikan pesanan kepada kasir, kemudian kasir mencatat pesanan secara manual sebelum diteruskan kepada bagian yang menyiapkan pesanan.

Proses pencatatan secara manual ini menimbulkan beberapa kendala:
* ❌ **Pencatatan Manual:** Rentan terjadi kesalahan catat atau pesanan tertukar saat kondisi warung ramai.
* ❌ **Monitoring Terbatas:** Kasir kesulitan memantau status pesanan yang sedang diproses.
* ❌ **Perhitungan Lambat:** Perhitungan total pembayaran masih dilakukan secara manual.
* ❌ **Arsip Tidak Terstruktur:** Riwayat transaksi belum tersimpan secara rapi dan terorganisir.

---

## 🎯 Tujuan Proyek

1. Membantu kasir dalam mencatat pesanan pelanggan secara cepat dan presisi.
2. Mengurangi risiko kesalahan pencatatan dan pesanan tertukar.
3. Mempermudah proses perhitungan total pembayaran secara otomatis.
4. Membantu kasir memantau status pesanan secara *real-time* (*Menunggu*, *Diproses*, *Selesai*).
5. Menyimpan data transaksi secara terstruktur untuk melihat riwayat dan laporan penjualan sederhana.

---

## 🎯 Ruang Lingkup Proyek (Scope)

| 🟢 IN SCOPE | 🔴 OUT OF SCOPE |
| :--- | :--- |
| Pendataan menu, gambar, dan harga warung kopi | Pemesanan langsung melalui HP pelanggan |
| Login pengguna / kasir | Sistem QR code untuk pemesanan |
| Input & jumlah pesanan pelanggan oleh kasir | Layanan pesan antar / *delivery* |
| Perhitungan total & pencatatan pembayaran otomatis | Pembayaran online otomatis (e-wallet / payment gateway) |
| Pengelolaan status pesanan (*Menunggu*, *Diproses*, *Selesai*) | Pengelolaan stok bahan baku & gaji karyawan |
| Penyimpanan & riwayat data transaksi | Sistem *membership* / poin pelanggan |
| Laporan penjualan sederhana | Pengelolaan promosi dan pemasaran |

---

## 👥 Tim Pengembang (Kelompok 8)

<!-- Banner Tim Pengembang -->
<p align="center">
  <img src="assets/banner2.jpg" alt="Tim Pengembang Kelompok 8" width="100%">
</p>

| ID | Nama | Peran | Kategori | Interest | Influence |
| :-: | :--- | :--- | :-: | :-: | :-: |
| **S01** | **Iqbal Kurniawan** | Project Manager / Ketua Kelompok | Internal | High | High |
| **S02** | **Rizqi Ananda** | Developer (Backend) | Internal | High | Medium |
| **S03** | **Irma Safitri** | Developer (Frontend / UI) | Internal | High | Medium |
| **S04** | **Jean Mosena** | Developer (Database) | Internal | High | Medium |

---

## 🤝 Stakeholder Eksternal

| ID | Stakeholder | Peran / Jabatan | Kategori | Interest | Influence |
| :-: | :--- | :--- | :-: | :-: | :-: |
| **S05** | Bpk Supriyanto | Pemilik Proyek / Klien (Sponsor) | Eksternal / Bisnis | High | High |
| **S06** | Kasir Warung Kopi | Pengguna Utama Sistem | Eksternal / Pengguna | High | Medium |
| **S07** | Waiter / Pembuat Pesanan | Penerima & Pemroses Pesanan | Eksternal / Pengguna | High | High |
| **S08** | Buk Cut Alna | Supervisor / Evaluator Proyek | Eksternal / Akademik | High | High |

---

## 🌲 Work Breakdown Structure (WBS)

Rincian pekerjaan mengikuti lima kategori pada jadwal pelaksanaan di bawah.

| Kode | Pekerjaan | Pekan |
| :-: | :--- | :-: |
| **1.0** | **Manajemen & Perencanaan Proyek** | 1 |
| 1.1 | Kickoff, identifikasi stakeholder, dan penyusunan ruang lingkup | 1 |
| 1.2 | Penyusunan backlog dan papan Jira | 1 |
| 1.3 | Penentuan jadwal dan pembagian peran tim | 1 |
| **2.0** | **Perancangan Sistem & Desain** | 2 |
| 2.1 | Perancangan basis data: pengguna, kategori, menu, meja, pesanan, item pesanan, pembayaran | 2 |
| 2.2 | Perancangan alur pesanan, status pesanan, dan pembayaran tunai | 2 |
| 2.3 | Perancangan antarmuka kasir untuk layar laptop dan ponsel | 2 |
| **3.0** | **Pengembangan Sistem (Coding)** | 3 |
| 3.1 | Autentikasi, peran kasir dan admin, serta pengelolaan akun aktif | 3 |
| 3.2 | Kelola menu bergambar: unggah, ganti, dan hapus gambar | 3 |
| 3.3 | Buat pesanan dengan pemilih menu visual dan perhitungan total | 3 |
| 3.4 | Daftar pesanan, perubahan status, dan pembayaran tunai dengan kembalian | 3 |
| 3.5 | Riwayat transaksi dan laporan penjualan | 3 |
| **4.0** | **Pengujian Sistem (Testing & Evaluation)** | 4 |
| 4.1 | Pengujian fitur, peran, dan validasi masukan | 4 |
| 4.2 | Perbaikan temuan pengujian | 4 |
| **5.0** | **Penyelesaian & Dokumentasi** | 4 |
| 5.1 | Dokumentasi teknis dan panduan menjalankan proyek | 4 |
| 5.2 | Penyusunan laporan akhir dan presentasi | 4 |

---

## 📅 Jadwal Pelaksanaan Proyek

| No | Kategori Pekerjaan (WBS) | Pekan Pelaksanaan |
| :-: | :--- | :-: |
| **1.0** | Manajemen & Perencanaan Proyek | Pekan 1 |
| **2.0** | Perancangan Sistem & Desain | Pekan 2 |
| **3.0** | Pengembangan Sistem (Coding) | Pekan 3 |
| **4.0** | Pengujian Sistem (Testing & Evaluation) | Pekan 4 |
| **5.0** | Penyelesaian & Dokumentasi | Pekan 4 |

---

## 🛠️ Teknologi yang Digunakan

| Bagian | Teknologi |
| :--- | :--- |
| Bahasa dan framework | PHP 8.3 atau lebih baru, Laravel 13 |
| Basis data | SQLite (bawaan) atau MySQL/MariaDB |
| Tampilan | Blade, Tailwind CSS 4, Vite |
| Interaksi halaman | JavaScript tanpa framework (fetch ke rute internal) |
| Pengujian | PHPUnit lewat `php artisan test` |
| Penyimpanan gambar | Gambar bawaan di `public/images/menu/` dan gambar upload di Laravel public disk (`storage/app/public`) |

---

## 🚀 Menjalankan Proyek di Lokal

Prasyarat: PHP 8.3+, Composer, Node.js 20+, dan database. Proyek memakai SQLite secara bawaan, jadi tidak perlu memasang server basis data. Untuk MySQL, ubah `DB_CONNECTION` dan nilai `DB_*` di `.env`.

Jalankan dari folder `warung kopi`:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000` lalu masuk dengan akun demo di atas.

Catatan:

- Di Windows, `cp .env.example .env` dapat diganti dengan `copy .env.example .env`.
- Bila memakai SQLite, pastikan berkas `database/database.sqlite` ada. Laravel membuatnya saat migrasi pertama bila folder `database` dapat ditulis.
- `php artisan migrate --seed` mengisi akun demo, kategori, sepuluh menu contoh, dan sepuluh meja.
- Sepuluh menu bawaan memakai gambar di `public/images/menu/` yang ikut ter-commit, jadi setelah clone lalu `migrate --seed` menu langsung bergambar tanpa upload ulang. Seeder aman dijalankan berulang: menu yang sudah ada tidak diubah harganya, statusnya, atau gambarnya.
- `php artisan storage:link` wajib dijalankan sekali agar gambar menu hasil upload admin dapat tampil dari folder `public/storage`.
- Untuk pengembangan tampilan, jalankan `npm run dev` di terminal lain. Untuk penggunaan biasa, `npm run build` sudah cukup.
- Menjalankan pengujian: `php artisan test`.

---

<p align="center">
  <i>Dikembangkan oleh <b>Kelompok 8 - MPPL 2026</b></i>
</p>
