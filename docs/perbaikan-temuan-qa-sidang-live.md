# Perbaikan Temuan QA Live Sidang Skripsi (Blocker, High, Medium)

Ringkasan perbaikan temuan blocker, tinggi, dan sedang dari laporan QA live sidang skripsi (`LAPORAN-QA-SIDANG-LIVE.md`) beserta keputusan owner (item 33). Temuan rendah (item 9 & 10 di laporan) tidak menjadi cakupan baru, dan PR #56 (penambahan akun 500) ditangani terpisah di luar PR ini.

---

## Ringkasan Per Temuan

### 1. [Blocker] Kuota pembimbing memblokir plotting Penguji 1–3 (`4/3` → `5/3`)
- **Penyebab:** `PlottingDosenPengajuanController::update()` menghitung jumlah baris `pengajuans` aktif milik pembimbing tanpa deduplikasi per mahasiswa dan tetap menjalankan validasi kuota meskipun kolom `pembimbing` tidak berubah. `Dosen::pengajuanPembimbingAktif()` juga ikut menghitung baris ganda (bimbingan + sempro + sidang) serta pengajuan yang sudah `selesai` atau `rejected`.
- **Perbaikan & Keputusan Owner (1):**
  - Menghitung kuota pembimbing berdasarkan **mahasiswa aktif unik** (`count(distinct id_mahasiswa)`), mengecualikan pengajuan `rejected`, assignment `ditolak`, serta mahasiswa yang sudah berstatus kelulusan `selesai` (`Dosen::pengajuanPembimbingAktif()`, `Dosen::scopeWithKuotaTerpakai()`, `Dosen::hitungKuotaTerpakai()`).
  - Tetap melewati pemeriksaan kuota di `PlottingDosenPengajuanController::update()` ketika `pembimbing` tidak berubah (`! $unchanged`) sehingga plotting `penguji 1–3` tetap dapat disimpan.
  - Konsisten dipakai di `/admin/plotting`, `/admin/daftar-dosen`, dan `/dosen/profil` (`ProfileController::edit()`).

### 2. [Blocker] Unduh dokumen skripsi final mengembalikan HTTP `500`
- **Penyebab:** `KelulusanController::download()` mendeklarasikan tipe kembalian `Symfony\Component\HttpFoundation\BinaryFileResponse`, padahal `Storage::disk('local')->download()` mengembalikan `StreamedResponse`, sehingga memicu `TypeError` (HTTP 500) saat diunduh oleh admin maupun mahasiswa.
- **Perbaikan:** Mengubah tipe kembalian menjadi `StreamedResponse`, memperketat null-check kepemilikan mahasiswa (`$user->mahasiswa !== null && $pengajuan !== null`), mengizinkan akses unduh bagi penguji utama fallback, serta memakai `Str::ascii()` untuk nama file unduhan (menangani nama file bukti revisi yang mengandung tanda em-dash).

### 3. [Tinggi] Tombol `Tetapkan Lulus` sebelum BA terbit, tanpa konfirmasi, & tetap tampil setelah `Selesai`
- **Penyebab:** Sebelumnya, `KelulusanController::tetapkan()` mengizinkan non-`sidang skripsi`, belum selalu membatasi keputusan BA dan transaksi lock, dan `resources/views/admin/verifikasi-detail.blade.php` tetap menampilkan `Tetapkan Lulus` / `Batalkan Lulus` tanpa dialog konfirmasi lengkap atau ketika status sudah `selesai`.
- **Perbaikan & Keputusan Owner (2):**
  - `KelulusanController::tetapkan()` dijalankan di dalam transaksi `lockForUpdate()`: `Tetapkan Lulus` hanya diizinkan untuk `jenis_pengajuan === 'sidang skripsi'` yang sudah `approved`, memiliki Berita Acara berstatus `terbit` dengan keputusan `lulus` atau `lulus bersyarat` (menolak `tidak lulus`), dan terkunci permanen setelah `status_kelulusan === 'selesai'`.
  - `Batalkan Lulus` (`belum lulus`) hanya diizinkan saat `status_kelulusan === 'lulus'`.
  - UI `verifikasi-detail.blade.php` menyembunyikan tombol penutupan pada non-sidang skripsi dan setelah `selesai`, menonaktifkan `Tetapkan Lulus` sebelum BA terbit lulus/lulus bersyarat, hanya menampilkan tombol aksi yang relevan (`Tetapkan Lulus` saat `belum lulus`, `Batalkan Lulus` saat `lulus`), dan keduanya memakai dialog konfirmasi (`notif-konfirmasi-tetapkan-lulus` & `notif-konfirmasi-batalkan-lulus`).

### 4. [Tinggi] Penguji Utama pada jadwal tidak terbaca sebagai penilai (`/dosen/penilaian/{id}` 404)
- **Penyebab:** Jadwal lama dapat memiliki `jadwals.id_dosen` sementara `pengajuans.id_penguji_1` masih kosong (`null`), sehingga pembacaan panel di `PenilaianSidang::panel()` dan query `Pengajuan::scopeForExaminer()` tidak mengenali penguji utama tersebut. Selain itu, sinkronisasi `Penjadwalan::sinkronkanPengujiUtama()` belum menangani slot `penguji 1` berstatus `ditolak` maupun `seminar proposal`.
- **Perbaikan & Keputusan Owner (3):**
  - **Jalur tulis (`Penjadwalan::sinkronkanPengujiUtama()`):** Penguji Utama yang dipilih saat membuat/mengubah jadwal otomatis mengisi `penguji 1` apabila `penguji 1` kosong atau `ditolak` (tidak pernah menyalin dosen yang sudah menjadi `pembimbing` atau memegang peran lain).
  - **Jalur baca untuk jadwal lama tanpa ubah data produksi (`Pengajuan::pengujiUtamaFallback()`, `scopeForExaminer()`, `PenilaianSidang::panel()`):** Apabila `penguji 1` kosong/`ditolak` dan `jadwal.id_dosen` bukan pemegang peran lain pada pengajuan tersebut, sistem memperlakukan `jadwal.id_dosen` sebagai `Penguji 1` di `/dosen/jadwal`, `/dosen/detail-penilaian`, `/dosen/dashboard`, `/dosen/penilaian/{id}`, `/admin/jadwal`, `/admin/berita-acara`, dan `/mahasiswa/dashboard`. `Pengajuan::muatDosenPeran()` ikut mengisi relasi `jadwal.dosen` dalam satu batch query agar tidak menambah query N+1.

### 5. [Tinggi] Notifikasi lonceng statis
- Sudah ditangani sebelumnya di `origin/main` oleh **PR #52** (admin) dan **PR #54** (mahasiswa & dosen) melalui pengosongan `App\View\Components\Navbar::$notifications`. Tidak diduplikasi di PR ini.

### 6. [Sedang] Zona waktu UTC menggeser tanggal mundur 1 hari pada WIB pagi
- **Penyebab:** `config/app.php` sebelumnya default ke `'UTC'`.
- **Perbaikan:** `config/app.php` memakai `env('APP_TIMEZONE', 'Asia/Jakarta')` dan `.env.example` menetapkan `APP_TIMEZONE=Asia/Jakarta` (catatan operasional: data historis yang sudah tersimpan di DB tidak diubah secara manual; seluruh timestamp dan tanggal baru memakai `Asia/Jakarta`).

### 7. [Sedang] Kartu `JADWAL SIDANG` & konteks `Dewan Penguji` di dashboard mahasiswa
- **Penyebab:** Saat mahasiswa sudah mendaftar `sidang skripsi` tetapi belum dijadwalkan, `MahasiswaController::jadwalTerdekat()` dapat jatuh kembali menampilkan jadwal `seminar proposal` yang BA-nya sudah `terbit`, dan heading kartu penguji selalu tertulis `Dewan Penguji Skripsi`.
- **Perbaikan:** Ketika `pengajuanSidang` berjenis `sidang skripsi`, jadwal sempro yang BA-nya sudah `terbit` diabaikan sehingga menampilkan `Belum dijadwalkan` sampai jadwal sidang tersedia; label kartu penguji mengikuti fase (`Dewan Penguji Skripsi` / `Dewan Penguji Sempro`) serta ikut menampilkan fallback Penguji Utama; bagian `Status Akhir Skripsi` diikat ke `$pengajuanKelulusan`.

### 8. [Sedang] Kartu `Status Akhir Skripsi` di dashboard admin & pembimbing
- **Penyebab:** `Pengajuan::ringkasKelulusan()` belum menyaring pengajuan `rejected` dan belum mendeduplikasi per mahasiswa, serta jalur fallback dosen tanpa profil belum mengirimkan `$kelulusanDashboard`.
- **Perbaikan:** `Pengajuan::ringkasKelulusan()` menyaring `jenis_pengajuan = 'sidang skripsi'`, `is_active = true`, `status_pengajuan != 'rejected'`, dan deduplikasi `unique('id_mahasiswa')`. `DosenController::index()`, fallback `! $dosen` di `DosenController::dashboard()`, dan `ProfileController::index()` seluruhnya mengirimkan `$kelulusanDashboard` tanpa menambah query N+1 (`status_kelulusan` juga disertakan pada `$pendingGrades` dashboard dosen).

---

## Verifikasi

Seluruh verifikasi dijalankan pada basis data SQLite `:memory:` sesuai `phpunit.xml` / `.env.example`:
- `tests/Feature/TemuanQaSidangLiveTest.php`
- `tests/Feature/JumlahQueryHalamanTest.php`
- Suite penuh `php artisan test` dan pengecekan gaya kode Pint (`php vendor/bin/pint --test`).
