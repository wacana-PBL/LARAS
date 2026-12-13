# Perbaikan Pantauan Mahasiswa Dosen dan Notifikasi Admin

Ringkasan penggantian data statis pada halaman `/dosen/pantauan-mahasiswa` dan dropdown notifikasi navbar admin agar seluruh tampilan memakai data nyata dari basis data atau state kosong yang akurat tanpa data contoh hardcoded.

## 1. Halaman Pantauan Mahasiswa Dosen (`/dosen/pantauan-mahasiswa`)

- **Routing & Kontroler (`routes/web.php`, `app/Http/Controllers/DosenController.php`):**
  - Route `/dosen/pantauan-mahasiswa` tetap berada dalam grup middleware `auth` + `Role:dosen` (tamu dialihkan ke login, non-dosen mendapat 403) dan memanggil `DosenController::pantauanMahasiswa()`.
  - Data diambil dari relasi `pengajuanPembimbing()->where('status_pembimbing', 'diterima')` milik profil `Dosen` pengguna yang sedang login (konsisten dengan `DosenController::dashboard()`), dideduplikasi per mahasiswa pada pengajuan terbaru, serta menghitung ringkasan `total`, `siap_sidang`, dan `menunggu_acc` dari basis data.
- **Evaluasi Kelayakan Batch (`app/Services/PersyaratanSkripsi.php`):**
  - Menambahkan `PersyaratanSkripsi::periksaBanyak()` untuk memuat pengajuan sempro/skripsi dan menghitung konsultasi valid dalam jumlah query konstan (tanpa N+1 per mahasiswa) sambil tetap menjaga kompatibilitas `periksa()` dan baris logbook legacy (`id_mahasiswa = null`).
  - Status `Siap Sidang` ditentukan dari terpenuhinya seluruh syarat di `PersyaratanSkripsi` (berita acara sempro terbit lulus / lulus bersyarat, minimal 13 bimbingan valid, dan penugasan pembimbing diterima).
- **Tampilan Blade (`resources/views/dosen/pantauan-mahasiswa.blade.php`):**
  - Menghapus seluruh data contoh statis (`Asfar Azuria`, `Bintang Pratama`, `Citra Lestari`), dropdown `filter-dosen` statis, dan tombol `ACC Sidang` / `ACC Semua Sidang` palsu.
  - Mengganti avatar eksternal `ui-avatars.com` dengan inisial lokal dan menampilkan progres `bimbingan_valid` terhadap batas `PersyaratanSkripsi::MINIMAL_KONSULTASI`.
  - Menangani kondisi kosong untuk dosen tanpa profil `Dosen`, dosen dengan 0 mahasiswa bimbingan (`Belum ada mahasiswa bimbingan.`), serta hasil filter/pencarian JS kosong (`#empty-state`) lengkap dengan pembaruan `aria-pressed` dan `aria-label`.

## 2. Notifikasi Navbar Admin

- **Komponen & View (`app/View/Components/Navbar.php`, `resources/views/components/navbar.blade.php`, `resources/views/components/notification-menu.blade.php`):**
  - Menghapus seluruh daftar notifikasi contoh statis pada varian admin (`$variant === 'admin'` maupun akun dengan role `admin` yang memakai layout umum).
  - Saat daftar kosong (`unread === 0`), badge angka unread dan tombol `Tandai semua dibaca` tidak dirender, tombol lonceng memakai `aria-label="Notifikasi, tidak ada yang belum dibaca"`, dan isi dropdown menampilkan pesan `"Belum ada notifikasi."`.
- **Keputusan Desain:**
  - Karena skema LARAS belum memiliki tabel `notifications`, PR ini tidak menambahkan tabel atau skema notifikasi baru dan memilih state kosong yang bersih agar tidak over-engineering.
- **Catatan di Luar Cakupan (untuk Owner):**
  - `app/View/Components/Navbar.php` masih memuat daftar notifikasi contoh statis untuk role non-admin (`mahasiswa` dan `dosen`); sengaja dipertahankan di luar cakupan agar PR tetap fokus pada admin.

## 3. Hasil Pengujian & Verifikasi

- **Pint (`php vendor/bin/pint --test` pada seluruh file PHP yang disentuh):** lulus (0 pelanggaran gaya kode).
- **PHPUnit (`php artisan test`, SQLite `:memory:`):** 160 tes tercatat — 159 lulus (`1619` assertions), 1 tes dilewati (`tests/Feature/PendaftaranSkripsiConcurrencyTest.php` yang khusus berjalan saat `LARAS_CONCURRENCY_TEST=1` dengan PostgreSQL lokal), 0 gagal.
  - `tests/Feature/PantauanMahasiswaDanNotifikasiAdminTest.php`: memverifikasi data bimbingan dosen login, akurasi ringkasan dan status `Siap Sidang` / `Dalam Bimbingan`, isolasi terhadap dosen lain dan penguji-saja, state kosong & dosen tanpa profil, otorisasi role (tamu/mahasiswa/admin), serta hilangnya data contoh admin dan tampilan state kosong notifikasi.
  - `tests/Feature/JumlahQueryHalamanTest.php`: memverifikasi rute `dosen.pantauan-mahasiswa` berada di bawah batas 9 query dan tidak bertambah antara 4 dan 12 mahasiswa bimbingan.
- **Build Frontend (`npm ci --ignore-scripts && npm run build`):** lulus (`vite build` selesai dalam 2.81s).
