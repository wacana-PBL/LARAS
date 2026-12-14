# Perbaikan Alur Pengajuan Sempro, Sinkronisasi Antrean/Dashboard Admin, dan Filter Plotting

## Ringkasan Akar Masalah

Hasil investigasi read-only pada `main` (`68a6c2e`) dan reproduksi lokal dua mahasiswa menemukan bahwa laporan "setelah mahasiswa pertama mengajukan sempro datanya tidak tampil di admin, sedangkan pengajuan mahasiswa lain tampil" dipicu oleh tiga bug terpisah:

1. **`DokumenController::store()` me-reset `status_pembimbing` menjadi `'pending'`:**
   Saat mahasiswa mendaftar sempro setelah bimbingannya disetujui (`status_pembimbing = 'diterima'`), `DokumenController::store()` menyalin `id_pembimbing` tetapi selalu menyetel `status_pembimbing => 'pending'`. Akibatnya `PengajuanController::queue()` (`/admin/verifikasi`) menyaring baris sempro tersebut sampai dosen pembimbing melakukan ACC ulang di `/dosen/pengajuan`. Sebaliknya, `/admin/dashboard` (`ProfileController::index()`) tidak memakai filter `status_pembimbing` sehingga angka "Menunggu Verifikasi" dan aktivitas tetap menampilkan data tersebut.
2. **Daftar ulang sempro setelah `rejected` mengalami *silent no-op* & duplikasi tidak terjaga:**
   Penolakan sebelumnya membiarkan `is_active = true`, sehingga `Pengajuan::firstOrCreate(['id_mahasiswa' => ..., 'jenis_pengajuan' => 'seminar proposal', 'is_active' => true])` mencocokkan baris `rejected` lama tanpa membuat pengajuan baru maupun mengubah status, sembari tetap mengembalikan flash sukses.
3. **Regresi antrean nonaktif dan filter plotting client-side:**
   Commit `cb2ddc6` menghapus `->where('is_active', true)` pada `PengajuanController::queue()`, sehingga data pending nonaktif bocor ke halaman 1 dan menggeser data lama ke `?page=2`. Sementara itu di `/admin/plotting`, filter jenis/status/sort hanya bekerja di DOM client-side atas 10 baris pada halaman pagination aktif.

## Perubahan yang Diterapkan

- **`app/Models/Pengajuan.php`:** Menambahkan `scopeMenungguVerifikasiAdmin()` sebagai satu sumber kebenaran untuk pengajuan aktif berstatus `pending` yang tanpa pembimbing atau sudah disetujui pembimbing (`status_pembimbing = 'diterima'`) dan tidak ditolak semua dosen.
- **`app/Services/PersyaratanSempro.php`:** Menambahkan `statusPembimbingAwal()` dan `siapkanPengajuan()` agar:
  - Persetujuan pembimbing yang sah (`bimbingan.status_pembimbing === 'diterima'`) dipertahankan saat membuat pengajuan sempro baru.
  - Jika bimbingan belum disetujui atau pengajuan sempro terakhir bersama pembimbing tersebut berstatus `status_pembimbing = 'ditolak'`, maka `status_pembimbing` disetel `'pending'` (menghormati penolakan/blokir sah).
  - Duplikasi pengajuan tanpa berkas saat sudah ada sempro aktif (`pending`/`approved`) ditolak dengan `ValidationException`.
  - Pengajuan ulang setelah `rejected` (sesuai form UI existing di `resources/views/mahasiswa/pendaftaran-sempro.blade.php`) menonaktifkan baris `rejected` lama (`is_active = false`) lalu membuat pengajuan `pending` baru (tidak pernah otomatis `approved`).
- **`app/Http/Controllers/DokumenController.php` & `app/Http/Controllers/PengajuanController.php`:**
  - `DokumenController::store()` dan cabang `'seminar proposal'` pada `PengajuanController::store()` disatukan memakai `PersyaratanSempro::siapkanPengajuan()` di dalam transaksi DB dengan `lockForUpdate()`.
  - `PengajuanController::queue()` memakai `scopeMenungguVerifikasiAdmin()` + `->orderByDesc('id')->paginate(5)->withQueryString()`.
- **`app/Http/Controllers/ProfileController.php`:** `counts['pending']` di `/admin/dashboard` kini memakai `Pengajuan::menungguVerifikasiAdmin()->count()` sehingga angka dashboard selalu cocok dengan `/admin/verifikasi`.
- **`app/Http/Controllers/MahasiswaController.php`:** Membedakan status card dashboard mahasiswa antara `MENUNGGU ACC PEMBIMBING` dan `MENUNGGU VERIFIKASI` agar selaras dengan halaman `/mahasiswa/pendaftaran/sempro`.
- **`app/Http/Controllers/PlottingDosenPengajuanController.php` & `resources/views/admin/plotting.blade.php`:** Memindahkan filter `jenis`, `status`, `sort`, dan pencarian `q` (case-insensitive via `LOWER(...) LIKE ?`) ke query SQL sebelum `paginate(10)->withQueryString()`, dengan tie-breaker `orderByDesc('id')` agar filter melintasi seluruh halaman.

## Tradeoff Status Dokumen Terpisah

Status pengajuan sempro (`pengajuans.status_pengajuan`, `pengajuans.status_pembimbing`) tetap terpisah dari status verifikasi dokumen (`dokumens.status_verifikasi`):
- Saat mahasiswa mengunggah berkas awal atau revisi baru ke pengajuan sempro yang masih aktif (`pending`/`approved`), `DokumenController::store()` menambahkan baris `Dokumen` baru dengan `status_verifikasi = 'belum diverifikasi'` tanpa menduplikasi `Pengajuan` dan tanpa mencabut `status_pembimbing = 'diterima'` yang sudah sah.
- **Tradeoff:** jika berkas diunggah ulang **setelah** pengajuan sempro berstatus `approved`, perubahan berkas tersebut dilacak melalui `dokumens.status_verifikasi = 'belum diverifikasi'` untuk diperiksa admin secara terpisah (`PATCH /admin/dokumen/{dokumen}/verifikasi`), bukan dengan me-reset `pengajuans.status_pengajuan` atau meminta ACC ulang pembimbing. Kebijakan ini dipilih agar persetujuan pembimbing yang sah tidak hilang dan jadwal/penilaian yang sudah berjalan tidak terputus tanpa keputusan bisnis baru.

## Reproduksi Dua Mahasiswa & Hasil Pengujian

- **Sebelum perbaikan** (reproduksi terisolasi pada `68a6c2e`): Mahasiswa 1 dan Mahasiswa 2 dengan bimbingan `diterima` sama-sama mengirim sempro → `/admin/dashboard` menunjukkan `pending = 2`, namun `/admin/verifikasi` menampilkan `0` item; daftar ulang pasca `rejected` mengembalikan flash sukses tetapi DB tetap 1 baris `rejected`; data pending nonaktif bocor ke `/admin/verifikasi` halaman 1; filter `/admin/plotting` hanya membaca 10 baris DOM halaman 1.
- **Sesudah perbaikan** (`tests/Feature/SemproAdminVisibilityAndPlottingTest.php`):
  - Dua mahasiswa daftar sempro (tanpa file & dengan file + upload revisi) mempertahankan `status_pembimbing = 'diterima'`, tetap `status_pengajuan = 'pending'`, keduanya tampil di `/admin/verifikasi` dan cocok dengan `counts['pending']` di `/admin/dashboard`.
  - Pengajuan dengan `status_pembimbing = 'pending'` tetap diblokir di kedua tempat hingga pembimbing ACC.
  - Baris `is_active = false` tersaring dari antrean verifikasi dan hitungan dashboard.
  - Pencarian & filter `/admin/plotting` menemukan data dari halaman 2 dan mempertahankan query string pagination.
  - Ownership, otorisasi lintas peran/dosen, dan pencegahan duplikasi submit terverifikasi.

## Batas Korelasi Live (SSH Produksi Timeout)

- Akses SSH read-only ke `root@103.253.146.247:22` tetap `Connection timed out`, sehingga status commit aktif di Coolify dan isi baris `pengajuans` pada database `laras_production` belum dapat diperiksa langsung dan tidak ada data/config produksi yang diubah atau dipulihkan secara massal.
