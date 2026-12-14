# Perbaikan Notifikasi Statis Navbar Mahasiswa dan Dosen

Ringkasan penghapusan data contoh notifikasi statis pada komponen navbar untuk role mahasiswa dan dosen (tindak lanjut keputusan owner pada item 27 setelah PR #52), sehingga seluruh role menampilkan state kosong yang bersih dan konsisten.

## 1. Audit Layout, Komponen, dan View

- **Komponen Navbar (`app/View/Components/Navbar.php`):**
  - Sebelumnya, PR #52 baru mengosongkan `$this->notifications` untuk admin (`$isAdmin`), sedangkan role non-admin (`mahasiswa`, `dosen`, dan fallback `default`) masih menerima 5 item notifikasi contoh statis (`Pendaftaran sidang perlu diperbaiki`, `Judul proposal disetujui`, `Jadwal sempro ditetapkan`, `Catatan bimbingan baru`, dan `Berkas terverifikasi`), termasuk tautan hardcoded ke `route('mahasiswa.bimbingan').'#notif-perbaikan-skripsi'`.
  - Seluruh daftar contoh tersebut dihapus dan disatukan menjadi `$this->notifications = [];` untuk semua role dan varian (`default`, `orange`, `admin`).
- **Komponen View & Layout Role:**
  - `resources/views/components/navbar.blade.php` menghitung `:unread` dari `$notifications` (`0` saat daftar kosong) dan meneruskannya ke `resources/views/components/notification-menu.blade.php`.
  - `resources/views/components/notification-menu.blade.php` sudah menangani kondisi kosong (`items = []`, `unread = 0`): badge angka (`[data-notif-badge]`) dan tombol `Tandai semua dibaca` (`[data-notif-read-all]`) tidak dirender, tombol lonceng memakai `aria-label="Notifikasi, tidak ada yang belum dibaca"`, dan isi panel menampilkan `"Belum ada notifikasi."`.
  - Seluruh halaman mahasiswa (`resources/views/mahasiswa/{dashboard,bimbingan,jadwal,profile}.blade.php` serta `pengajuan`, `pendaftaran-sempro`, `pendaftaran-skripsi` melalui `resources/views/components/pembimbing-shell.blade.php` di dalam `resources/views/layouts/app.blade.php`) dan seluruh halaman dosen (memakai `resources/views/layouts/dosen.blade.php`) merender `<x-navbar>`, sehingga otomatis mewarisi state kosong yang seragam.
  - Komponen `<x-notif-dialog>` pada beberapa halaman merupakan dialog konfirmasi/informasi aksi pengguna (bukan notifikasi navbar) dan tidak diubah.
- **Keputusan Desain:**
  - Tetap tidak menambahkan tabel `notifications` maupun skema baru karena belum diperlukan oleh cakupan perbaikan ini.

## 2. Pengujian Otomatis (`tests/Feature/NotifikasiNavbarMahasiswaDanDosenTest.php`)

Menambahkan feature test baru untuk memastikan:
- Seluruh halaman utama mahasiswa (`mahasiswa.dashboard`, `mahasiswa.pengajuan`, `mahasiswa.bimbingan`, `mahasiswa.jadwal`, `mahasiswa.pendaftaran.sempro`, `mahasiswa.pendaftaran.skripsi`, dan `profile.edit` dengan navbar varian `orange`) tidak memuat satu pun teks notifikasi contoh lama maupun tautan `#notif-perbaikan-skripsi`, tidak merender `[data-notif-badge]`, `[data-notif-read-all]`, atau `[data-notif-item]`, serta menampilkan pesan `"Belum ada notifikasi."` dan `aria-label="Notifikasi, tidak ada yang belum dibaca"`.
- Seluruh halaman utama dosen (`dosen.dashboard`, `dosen.bimbingan`, `dosen.pengajuan`, `dosen.judul-tawaran`, `dosen.jadwal`, `dosen.detail-penilaian`, `dosen.pantauan-mahasiswa`, dan `profile.edit`) memenuhi pemeriksaan state kosong yang sama.
- Instansiasi langsung `App\View\Components\Navbar` mengembalikan `$notifications === []` untuk role `mahasiswa`, `dosen`, dan `admin` pada varian `default`, `orange`, dan `admin`.

## 3. Hasil Pengujian & Verifikasi

- **Pint (`php vendor/bin/pint --test app/View/Components/Navbar.php tests/Feature/NotifikasiNavbarMahasiswaDanDosenTest.php`):** lulus pada 2 file (`PASS`, 0 pelanggaran gaya kode).
- **PHPUnit terarah (`php artisan test --filter=NotifikasiNavbarMahasiswaDanDosenTest`):** 3 tes lulus (`264` assertions, `943ms`).
- **PHPUnit penuh (`php artisan test`, SQLite `:memory:`):** 163 tes tercatat — 162 lulus (`1883` assertions, `34819ms`), 1 tes dilewati (`tests/Feature/PendaftaranSkripsiConcurrencyTest.php` yang hanya berjalan saat `LARAS_CONCURRENCY_TEST=1` dengan PostgreSQL lokal `laras_skripsi_test`), 0 gagal.
- **Build Frontend (`npm run build`):** lulus (`vite v8.3.8`, selesai dalam `2.34s`).
